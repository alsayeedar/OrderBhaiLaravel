<?php

namespace App\Http\Controllers\Shop;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Jobs\SyncShipmentStatus;
use App\Models\Order;
use App\Services\Courier\CourierManager;
use App\Services\Courier\DestinationCourier;
use App\Services\PlanLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Throwable;

class CourierController extends Controller
{
    public function __construct(private readonly CourierManager $manager, private readonly PlanLimiter $plans) {}

    public function connection(Request $request, string $provider): RedirectResponse
    {
        $tenant = $request->user()->tenant;
        try {
            $ok = $this->manager->driver($tenant, $provider)->checkConnection();
        } catch (Throwable) {
            $ok = false;
        }

        return back()->with('active_tab', 'couriers')->with('toast', $ok
            ? __(':provider connection successful.', ['provider' => ucfirst($provider)])
            : __('Could not verify saved credentials. Check the keys and try again.'));
    }

    public function refresh(Order $order): RedirectResponse
    {
        Gate::authorize('markDelivered', $order);
        abort_unless($order->shipment, 404);
        try {
            SyncShipmentStatus::dispatchSync($order->shipment->id, $order->tenant_id);
        } catch (Throwable) {
            return back()->withErrors(['courier' => __('Tracking unavailable. Try refreshing later.')]);
        }

        return back()->with('toast', __('Tracking updated.'));
    }

    public function batch(Request $request): View
    {
        $tenant = $request->user()->tenant;
        abort_unless($this->plans->hasFeature($tenant, 'courier'), 403);
        $configuredCourier = $this->manager->defaultCourierFor($tenant);
        $availableDrivers = $this->manager->availableDrivers($tenant);
        $defaultCourier = array_key_exists($configuredCourier, $availableDrivers) ? $configuredCourier : 'mock';
        $orders = Order::query()->where('tenant_id', $tenant->id)->where('status', OrderStatus::Confirmed)
            ->whereNull('booking_token')->whereDoesntHave('shipment')->with('customer')->oldest('id')->paginate(10);

        return view('orders.batch', compact('orders', 'defaultCourier', 'configuredCourier', 'availableDrivers'));
    }

    public function lookup(Request $request, Order $order): JsonResponse
    {
        Gate::authorize('dispatch', $order);
        $tenant = $request->user()->tenant;
        abort_unless($this->plans->hasFeature($tenant, 'courier'), 403);
        $provider = $this->manager->defaultCourierFor($tenant);
        abort_unless(in_array($provider, ['pathao', 'redx'], true)
            && $provider === $request->query('provider') && config("orderbhai.{$provider}_enabled"), 422);

        $input = $request->validate([
            'level' => ['required', 'in:city,zone,area,quote'],
            'parent' => ['nullable', 'integer', 'min:1'],
            'city_id' => ['nullable', 'integer', 'min:1'],
            'zone_id' => ['nullable', 'integer', 'min:1'],
            'area_id' => ['nullable', 'integer', 'min:1'],
            'weight_g' => ['required_if:level,quote', 'integer', $provider === 'pathao' ? 'between:500,10000' : 'min:1'],
        ]);
        $level = $input['level'];
        $parent = $input['parent'] ?? null;
        if ($level === 'quote') {
            abort_unless($provider === 'pathao' ? isset($input['city_id'], $input['zone_id']) : isset($input['area_id']), 422);
        } elseif ($provider === 'pathao' && $level !== 'city') {
            abort_unless($parent, 422);
        }

        try {
            $driver = $this->manager->driver($tenant, $provider);
            if ($driver instanceof DestinationCourier) {
                if ($level === 'quote') {
                    return response()->json(['amount' => round($driver->quote($input, $order->cod_amount), 2)]);
                }
                $rows = Cache::remember("destinations:{$tenant->id}:{$provider}:{$level}:{$parent}", 3600,
                    fn () => $driver->destinations($level, $parent));

                return response()->json(['options' => $rows]);
            }
        } catch (Throwable) {
            return response()->json(['message' => 'Courier lookup unavailable.'], 502);
        }

        abort(422);
    }
}
