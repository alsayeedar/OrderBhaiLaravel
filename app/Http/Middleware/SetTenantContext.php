<?php

namespace App\Http\Middleware;

use App\Services\Billing\SubscriptionService;
use App\Services\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $context = app(TenantContext::class);

        if ($user && ! $user->is_super_admin) {
            if (! $user->tenant || $user->tenant->isSuspended()) {
                Auth::guard('web')->logout();

                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                return redirect()->route('login')
                    ->withErrors(['email' => __('This shop is suspended. Contact support.')]);
            }

            $user->tenant->unsetRelation('currentSubscription');
            $end = $user->tenant->currentSubscription?->ends_on;
            if ($end && $end->toDateString() < today('Asia/Dhaka')->toDateString()) {
                app(SubscriptionService::class)->expire($user->tenant_id);
                $user->tenant->unsetRelation('currentSubscription');
            }

            $context->set($user->tenant_id);
        }

        try {
            return $next($request);
        } finally {
            $context->clear();
        }
    }
}
