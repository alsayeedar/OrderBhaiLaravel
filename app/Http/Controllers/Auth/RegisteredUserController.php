<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterShopRequest;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(Request $request): View
    {
        $slug = (string) $request->query('plan', 'free');
        $plans = Plan::query()
            ->where('is_active', true)
            ->orderBy('price_bdt')
            ->get();
        $selectedPlan = $plans->firstWhere('slug', $slug);

        return view('auth.register', [
            'plans' => $plans,
            'selectedPlan' => $selectedPlan,
        ]);
    }

    public function store(RegisterShopRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $user = DB::transaction(function () use ($validated) {
            $freePlan = Plan::query()->where('slug', 'free')->firstOrFail();

            $tenant = Tenant::query()->create([
                'shop_name' => $validated['shop_name'],
                'slug' => Tenant::uniqueSlug($validated['shop_name']),
                'owner_phone' => $validated['phone'],
                'status' => 'active',
                'next_order_number' => 1,
            ]);

            $user = User::query()->create([
                'tenant_id' => $tenant->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => UserRole::Owner,
                'is_super_admin' => false,
            ]);

            Subscription::query()->create([
                'tenant_id' => $tenant->id,
                'plan_id' => $freePlan->id,
                'starts_on' => now()->toDateString(),
                'ends_on' => null,
                'status' => 'active',
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        $planSlug = (string) ($validated['plan'] ?? 'free');
        if ($planSlug !== '' && $planSlug !== 'free') {
            $chosenPlan = Plan::query()
                ->where('slug', $planSlug)
                ->where('is_active', true)
                ->first();

            if ($chosenPlan && (float) $chosenPlan->price_bdt > 0) {
                return redirect()->route('billing.checkout', $chosenPlan);
            }
        }

        return redirect(route('dashboard', absolute: false));
    }
}
