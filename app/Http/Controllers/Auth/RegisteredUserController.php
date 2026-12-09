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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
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

        return redirect(route('dashboard', absolute: false));
    }
}
