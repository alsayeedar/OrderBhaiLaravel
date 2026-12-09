<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\View\View;

class AdminSubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $planSlug = (string) $request->query('plan', 'all');
        $search = trim((string) $request->query('search', ''));

        if (! in_array($status, ['all', 'active', 'expired', 'cancelled'], true)) {
            $status = 'all';
        }

        $plans = Plan::query()->orderBy('price_bdt')->get();
        $today = now('Asia/Dhaka')->toDateString();
        $inSevenDays = now('Asia/Dhaka')->addDays(7)->toDateString();

        $activeCount = Subscription::withoutGlobalScopes()->where('status', 'active')->count();
        $activePaidCount = Subscription::withoutGlobalScopes()
            ->join('plans', 'subscriptions.plan_id', '=', 'plans.id')
            ->where('subscriptions.status', 'active')
            ->where('plans.price_bdt', '>', 0)
            ->count();
        $expiringSoonCount = Subscription::withoutGlobalScopes()
            ->where('status', 'active')
            ->whereNotNull('ends_on')
            ->whereBetween('ends_on', [$today, $inSevenDays])
            ->count();
        $endedCount = Subscription::withoutGlobalScopes()
            ->whereIn('status', ['expired', 'cancelled'])
            ->count();

        $subscriptions = Subscription::withoutGlobalScopes()
            ->with(['tenant', 'plan'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($planSlug !== 'all', fn ($query) => $query->whereHas('plan', fn ($q) => $q->where('slug', $planSlug)))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('payment_reference', 'like', "%{$search}%")
                        ->orWhereHas('tenant', fn ($t) => $t->where('shop_name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.subscriptions.index', [
            'subscriptions' => $subscriptions,
            'plans' => $plans,
            'activeStatus' => $status,
            'activePlan' => $planSlug,
            'search' => $search,
            'activeCount' => $activeCount,
            'activePaidCount' => $activePaidCount,
            'expiringSoonCount' => $expiringSoonCount,
            'endedCount' => $endedCount,
        ]);
    }

    public function expire(): RedirectResponse
    {
        Artisan::call('subscriptions:expire');

        return redirect()
            ->route('admin.subscriptions.index')
            ->with('toast', trim(Artisan::output()) ?: __('Subscription expiry check completed.'));
    }
}
