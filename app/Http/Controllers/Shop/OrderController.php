<?php

namespace App\Http\Controllers\Shop;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\StoreOrderRequest;
use App\Http\Requests\Shop\UpdateOrderRequest;
use App\Jobs\SyncShipmentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\Courier\CourierManager;
use App\Services\OrderService;
use App\Services\PlanLimiter;
use App\Support\Phone;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly OrderService $orderService,
        private readonly PlanLimiter $planLimiter,
        private readonly CourierManager $courierManager,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Order::class);

        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $validStatuses = array_map(fn (OrderStatus $s) => $s->value, OrderStatus::cases());
        if ($status !== 'all' && ! in_array($status, $validStatuses, true)) {
            $status = 'all';
        }

        $countsByStatus = Order::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalCount = (int) $countsByStatus->sum();

        $orders = Order::query()
            ->with('customer')
            ->withSum('items', 'quantity')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($search !== '', function ($query) use ($search) {
                $normalizedPhone = Phone::normalize($search);
                $query->where(function ($sub) use ($search, $normalizedPhone) {
                    $sub->where('order_number', 'like', "%{$search}%")
                        ->orWhere('recipient_name', 'like', "%{$search}%")
                        ->orWhere('recipient_phone', 'like', "%{$search}%");
                    if ($normalizedPhone !== '') {
                        $sub->orWhere('recipient_phone', 'like', "%{$normalizedPhone}%");
                    }
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('orders.index', [
            'orders' => $orders,
            'activeStatus' => $status,
            'search' => $search,
            'countsByStatus' => $countsByStatus,
            'totalCount' => $totalCount,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', Order::class);

        $tenant = $request->user()->tenant;
        $products = Product::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'photo_path', 'price', 'stock_qty']);

        return view('orders.create', [
            'products' => $products,
            'canCreateOrder' => $this->planLimiter->canCreateOrder($tenant),
            'ordersUsed' => $this->planLimiter->ordersUsedThisMonth($tenant),
            'orderLimit' => $this->planLimiter->orderLimit($tenant),
            'plan' => $tenant->currentPlan(),
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $this->authorize('create', Order::class);

        $order = $this->orderService->create(
            $request->user()->tenant,
            $request->user(),
            $request->validated(),
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('toast', __("Order {$order->order_number} created."));
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['customer', 'items', 'statusHistories.changedBy', 'creator', 'shipment.codSettlement']);
        $tenant = $request->user()->tenant;

        return view('orders.show', [
            'order' => $order,
            'canUseCourier' => $this->planLimiter->hasFeature($tenant, 'courier'),
            'availableDrivers' => $this->courierManager->availableDrivers($tenant),
            'defaultCourier' => $this->courierManager->defaultCourierFor($tenant),
        ]);
    }

    public function edit(Order $order): View
    {
        $this->authorize('update', $order);

        $order->load(['customer', 'items']);
        $existingProductIds = $order->items->pluck('product_id')->all();

        $products = Product::query()
            ->where(function ($query) use ($existingProductIds) {
                $query->where('is_active', true);
                if ($existingProductIds !== []) {
                    $query->orWhereIn('id', $existingProductIds);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'photo_path', 'price', 'stock_qty']);

        return view('orders.edit', [
            'order' => $order,
            'products' => $products,
        ]);
    }

    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        $this->authorize('update', $order);

        $order = $this->orderService->updatePending($order, $request->validated());

        return redirect()
            ->route('orders.show', $order)
            ->with('toast', __("Order {$order->order_number} updated."));
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('confirm', $order);

        $order = $this->orderService->transition(
            $order,
            OrderStatus::Confirmed,
            $request->user(),
            'Order confirmed',
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('toast', __("Order {$order->order_number} confirmed."));
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('cancel', $order);

        $order = $this->orderService->transition(
            $order,
            OrderStatus::Cancelled,
            $request->user(),
            'Order cancelled',
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('toast', __("Order {$order->order_number} cancelled."));
    }

    public function markPacked(Order $order): RedirectResponse
    {
        $this->authorize('markPacked', $order);

        $order = $this->orderService->markPacked($order);

        return redirect()
            ->route('orders.show', $order)
            ->with('toast', __("Order {$order->order_number} marked as packed."));
    }

    public function invoice(Request $request, Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['customer', 'items', 'shipment']);

        return view('print.invoice', [
            'tenant' => $request->user()->tenant,
            'order' => $order,
        ]);
    }

    public function packingSlip(Request $request, Order $order): View
    {
        $this->authorize('view', $order);

        $order->load(['customer', 'items', 'shipment']);

        return view('print.packing-slip', [
            'tenant' => $request->user()->tenant,
            'order' => $order,
        ]);
    }

    public function resolveBooking(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('dispatch', $order);

        $data = $request->validate([
            'booking_token' => ['required', 'uuid'],
            'resolution' => ['required', 'in:booked,absent'],
            'tracking_code' => ['required_if:resolution,booked', 'prohibited_if:resolution,absent', 'nullable', 'string', 'max:80'],
            'verified' => ['accepted'],
        ]);

        $this->orderService->resolveBooking($order, $request->user(), $data['booking_token'], $data['tracking_code'] ?? null);

        return redirect()->route('orders.show', $order)->with('toast', __('Booking resolved.'));
    }

    public function dispatchCourier(Request $request, Order $order): RedirectResponse|JsonResponse
    {
        $this->authorize('dispatch', $order);

        $validated = $request->validate([
            'courier' => ['nullable', 'string', 'in:mock,steadfast,pathao,redx'],
        ]);

        $courier = $validated['courier'] ?? $this->courierManager->defaultCourierFor($request->user()->tenant);
        $parcel = $request->validate(match ($courier) {
            'pathao' => [
                'weight_g' => ['required', 'integer', 'between:500,10000'],
                'city_id' => ['required', 'integer', 'min:1'],
                'zone_id' => ['required', 'integer', 'min:1'],
                'area_id' => ['nullable', 'integer', 'min:1'],
            ],
            'redx' => [
                'weight_g' => ['required', 'integer', 'min:1'],
                'area_id' => ['required', 'integer', 'min:1'],
                'area_name' => ['required', 'string', 'max:150'],
                'declared_value' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            ],
            default => [],
        });

        $order = $this->orderService->dispatch(
            $order,
            $request->user(),
            $courier,
            $parcel,
        );

        if ($request->expectsJson()) {
            return response()->json(['tracking' => $order->shipment->tracking_code]);
        }

        return redirect()
            ->route('orders.show', $order)
            ->with('toast', __("Order {$order->order_number} sent to courier."));
    }

    public function markDelivered(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('markDelivered', $order);

        $order = $this->orderService->transition(
            $order,
            OrderStatus::Delivered,
            $request->user(),
            'Marked delivered manually',
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('toast', __("Order {$order->order_number} marked delivered."));
    }

    public function markReturned(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('markReturned', $order);

        $restock = $request->boolean('restock', true);

        $order = $this->orderService->transition(
            $order,
            OrderStatus::Returned,
            $request->user(),
            $restock ? 'Marked returned (items restocked)' : 'Marked returned',
            $restock,
        );

        return redirect()
            ->route('orders.show', $order)
            ->with('toast', __("Order {$order->order_number} marked returned."));
    }

    public function simulateCourier(Request $request, Order $order): RedirectResponse
    {
        $this->authorize('markDelivered', $order);

        $validated = $request->validate([
            'outcome' => ['required', 'string', 'in:delivered,returned'],
        ]);

        $shipment = $order->shipment;
        abort_unless($shipment !== null && $shipment->courier_name === 'mock', 404);

        $shipment->update([
            'courier_response' => array_merge($shipment->courier_response ?? [], [
                'simulated' => $validated['outcome'],
            ]),
        ]);

        SyncShipmentStatus::dispatchSync($shipment->id, $shipment->tenant_id);

        return redirect()
            ->route('orders.show', $order)
            ->with('toast', __("Simulated {$validated['outcome']} for {$order->order_number}."));
    }
}
