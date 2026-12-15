@php
    $user = auth()->user();
    $tenant = $user?->tenant;
    $plan = $tenant?->currentPlan();
    $limiter = app(\App\Services\PlanLimiter::class);

    $navItems = [];
    if ($user?->is_super_admin) {
        $navItems[] = ['label' => __('Overview'), 'route' => 'admin.dashboard', 'active' => request()->routeIs('admin.dashboard')];
        $navItems[] = ['label' => __('Shops'), 'route' => 'admin.tenants.index', 'active' => request()->routeIs('admin.tenants.*')];
        $navItems[] = ['label' => __('Plans'), 'route' => 'admin.plans.index', 'active' => request()->routeIs('admin.plans.*')];
        $navItems[] = ['label' => __('Subscriptions'), 'route' => 'admin.subscriptions.index', 'active' => request()->routeIs('admin.subscriptions.*')];
        $navItems[] = ['label' => __('Payments'), 'route' => 'admin.payments.index', 'active' => request()->routeIs('admin.payments.*')];
        $navItems[] = ['label' => __('Users'), 'route' => 'admin.users.index', 'active' => request()->routeIs('admin.users.*')];
        $navItems[] = ['label' => __('System'), 'route' => 'admin.system.index', 'active' => request()->routeIs('admin.system.*')];
    } else {
        if ($user?->hasRole('owner', 'manager')) {
            $navItems[] = ['label' => __('Dashboard'), 'route' => 'dashboard', 'active' => request()->routeIs('dashboard')];
        }
        if ($user?->hasRole('owner', 'manager', 'staff', 'packer')) {
            $navItems[] = ['label' => __('Orders'), 'route' => 'orders.index', 'active' => request()->routeIs('orders.*')];
            $navItems[] = ['label' => __('Products'), 'route' => 'products.index', 'active' => request()->routeIs('products.*')];
        }
        if ($user?->hasRole('owner', 'manager', 'staff')) {
            $navItems[] = ['label' => __('Customers'), 'route' => 'customers.index', 'active' => request()->routeIs('customers.*')];
        }
        if ($user?->hasRole('owner', 'manager')) {
            $navItems[] = ['label' => __('COD'), 'route' => 'cod.index', 'active' => request()->routeIs('cod.*')];
        }
        if ($user?->isOwner()) {
            $navItems[] = ['label' => __('Team'), 'route' => 'team.index', 'active' => request()->routeIs('team.*')];
            $navItems[] = ['label' => __('Settings'), 'route' => 'settings.edit', 'active' => request()->routeIs('settings.*')];
            $navItems[] = ['label' => __('Billing'), 'route' => 'billing.index', 'active' => request()->routeIs('billing.*')];
        }
    }

    $usedOrders = ($tenant && ! $user?->is_super_admin) ? $limiter->ordersUsedThisMonth($tenant) : 0;
    $orderLimit = ($tenant && ! $user?->is_super_admin) ? $limiter->orderLimit($tenant) : null;
    $planPct = ($orderLimit && $orderLimit > 0) ? min(100, (int) round(($usedOrders / $orderLimit) * 100)) : 34;
    $planLine = $plan
        ? ($plan->order_limit !== null
            ? __(':used of :limit orders this month', ['used' => $usedOrders, 'limit' => $plan->order_limit])
            : __(':used orders this month', ['used' => $usedOrders]))
        : __('Free plan');
    $homeRoute = $user?->is_super_admin ? route('admin.dashboard') : route('dashboard');
@endphp

<!-- Mobile top bar -->
<header class="lg:hidden sticky top-0 z-30 bg-white border-b border-wizard/15 px-5 py-3.5 flex items-center justify-between gap-3">
    <div class="flex items-center gap-3 min-w-0">
        <button
            type="button"
            @click="mobileMenuOpen = !mobileMenuOpen"
            class="wz-btn-line px-3 py-1.5 text-xs"
            :aria-expanded="mobileMenuOpen.toString()"
            aria-label="{{ __('Toggle navigation menu') }}"
        >
            <span x-show="!mobileMenuOpen">{{ __('Menu') }}</span>
            <span x-show="mobileMenuOpen" x-cloak>{{ __('Close') }}</span>
        </button>

        <a href="{{ $homeRoute }}" class="flex items-center gap-2 text-lg font-semibold text-wizard truncate">
            <svg width="20" height="20" viewBox="0 0 22 22" aria-hidden="true" class="shrink-0">
                <path d="M11 0c1 6 5 10 11 11-6 1-10 5-11 11-1-6-5-10-11-11C6 10 10 6 11 0z" fill="#1b1b1b" />
            </svg>{{ config('app.name', 'OrderBhai') }}
        </a>
    </div>

    <div class="flex items-center gap-2 shrink-0">
        <button
            type="button"
            x-data="{ hasTour: false }"
            @tour:ready.window="hasTour = Boolean($event.detail?.available)"
            x-show="hasTour"
            x-cloak
            @click="mobileMenuOpen = false; $dispatch('start-product-tour')"
            class="wz-btn-line px-2.5 py-1.5 text-xs"
        >
            {{ __('tour.button') }}
        </button>

        <form method="POST" action="{{ route('locale.update') }}" class="flex items-center gap-1 font-mono text-xs">
            @csrf
            <button
                type="submit"
                name="locale"
                value="en"
                class="px-1 py-1 cursor-pointer {{ app()->getLocale() === 'en' ? 'border-b-2 border-wizard font-bold text-wizard' : 'text-wizard/50 hover:text-wizard' }}"
            >
                EN
            </button>
            <button
                type="submit"
                name="locale"
                value="bn"
                class="px-1 py-1 cursor-pointer {{ app()->getLocale() === 'bn' ? 'border-b-2 border-wizard font-bold text-wizard' : 'text-wizard/50 hover:text-wizard' }}"
            >
                BN
            </button>
        </form>
    </div>
</header>

<!-- Mobile full-width drawer -->
<div
    x-show="mobileMenuOpen"
    x-cloak
    class="lg:hidden fixed inset-x-0 top-[62px] bottom-0 z-30 bg-white border-t border-wizard/15 flex flex-col justify-between p-5 overflow-y-auto"
>
    <nav class="space-y-1" aria-label="{{ __('Main navigation') }}">
        @foreach ($navItems as $idx => $item)
            <a
                href="{{ route($item['route']) }}"
                @if ($item['active']) aria-current="page" @endif
                class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-base font-medium transition {{ $item['active'] ? 'bg-wizard text-white' : 'text-wizard hover:bg-mist' }}"
            >
                <span class="font-mono text-xs {{ $item['active'] ? 'text-lime' : 'text-wizard/50' }}">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    <div class="pt-5 mt-6 space-y-4">
        @if ($user && ! $user->is_super_admin)
            <div class="rounded-[18px] border-[1.5px] border-b-[5px] border-wizard p-4">
                <p class="text-sm font-semibold"><span class="wz-hl">{{ __(':plan plan', ['plan' => $plan?->name ?? 'Free']) }}</span></p>
                <p class="mt-3 font-mono text-xs">{{ $planLine }}</p>
                <div class="mt-2 h-2 rounded-full bg-mist overflow-hidden">
                    <div class="h-2 rounded-full bg-wizard" style="width: {{ $planPct }}%"></div>
                </div>
                <p class="mt-2 font-mono text-xs text-wizard/60">
                    {{ $orderLimit !== null ? __(':count limit / month', ['count' => $orderLimit]) : __('Unlimited orders') }}
                </p>
            </div>
        @endif

        @if ($user)
            <div class="flex items-center justify-between gap-3 border-t border-wizard/15 pt-4">
                <div class="min-w-0">
                    <a href="{{ route('profile.edit') }}" class="block truncate text-sm font-semibold text-wizard hover:underline underline-offset-4">
                        {{ $user->name }}
                    </a>
                    <p class="truncate font-mono text-xs text-wizard/60">
                        {{ $user->is_super_admin ? __('Super admin') : (($user->role?->label() ?? '') . ($tenant ? ' · '.$tenant->shop_name : '')) }}
                    </p>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                    @csrf
                    <button type="submit" class="font-mono text-xs underline underline-offset-4 cursor-pointer">{{ __('Log out') }}</button>
                </form>
            </div>
        @endif
    </div>
</div>

<!-- Desktop sticky sidebar (260px) -->
<aside class="hidden border-r border-wizard/15 bg-white lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col" aria-label="{{ __('Sidebar') }}">
    <div class="h-[76px] px-6 flex items-center border-b border-wizard/15 shrink-0">
        <a href="{{ $homeRoute }}" class="flex items-center gap-2 text-lg font-semibold text-wizard shrink-0">
            <svg width="22" height="22" viewBox="0 0 22 22" aria-hidden="true">
                <path d="M11 0c1 6 5 10 11 11-6 1-10 5-11 11-1-6-5-10-11-11C6 10 10 6 11 0z" fill="#1b1b1b" />
            </svg>{{ config('app.name', 'OrderBhai') }}
        </a>
    </div>

    <div class="flex flex-col flex-1 min-h-0 p-5">
    <nav class="flex-1 space-y-1 overflow-y-auto pr-1" aria-label="{{ __('Main navigation') }}">
        @foreach ($navItems as $idx => $item)
            <a
                href="{{ route($item['route']) }}"
                @if ($item['active']) aria-current="page" @endif
                class="flex items-center gap-3 rounded-[10px] px-3 py-2.5 text-[0.95rem] font-medium transition {{ $item['active'] ? 'bg-wizard text-white' : 'text-wizard hover:bg-mist' }}"
            >
                <span class="font-mono text-xs {{ $item['active'] ? 'text-lime' : 'text-wizard/50' }}">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</span>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>

    @if ($user && ! $user->is_super_admin)
        <div class="mt-5 rounded-[18px] border-[1.5px] border-b-[5px] border-wizard p-4 shrink-0">
            <p class="text-sm font-semibold"><span class="wz-hl">{{ __(':plan plan', ['plan' => $plan?->name ?? 'Free']) }}</span></p>
            <p class="mt-3 font-mono text-xs">{{ $planLine }}</p>
            <div class="mt-2 h-2 rounded-full bg-mist overflow-hidden">
                <div class="h-2 rounded-full bg-wizard" style="width: {{ $planPct }}%"></div>
            </div>
            <div class="mt-2 flex items-center justify-between gap-2 font-mono text-xs text-wizard/65">
                <span>{{ $orderLimit !== null ? __(':count / month', ['count' => $orderLimit]) : __('Unlimited orders') }}</span>
                @if ($user->isOwner())
                    <a href="{{ route('billing.index') }}" class="underline underline-offset-4 text-wizard hover:font-bold">{{ __('Plans') }}</a>
                @endif
            </div>
        </div>
    @elseif ($user?->is_super_admin)
        <div class="mt-5 rounded-[18px] border-[1.5px] border-b-[5px] border-wizard p-4 shrink-0">
            <p class="text-sm font-semibold"><span class="wz-hl">{{ __('Platform Admin') }}</span></p>
            <p class="mt-2.5 font-mono text-xs text-wizard/75">{{ __('SaaS tenants, plans, payments & system health.') }}</p>
        </div>
    @endif

    @if ($user)
        <div class="mt-5 flex items-center justify-between gap-3 border-t border-wizard/15 pt-4 shrink-0">
            <div class="min-w-0">
                <a href="{{ route('profile.edit') }}" class="block truncate text-sm font-semibold text-wizard hover:underline underline-offset-4">
                    {{ $user->name }}
                </a>
                <p class="truncate font-mono text-xs text-wizard/60">
                    {{ $user->is_super_admin ? __('Super admin') : ($user->role?->label() ?? '') }}
                </p>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" class="font-mono text-xs underline underline-offset-4 hover:font-bold cursor-pointer">{{ __('Log out') }}</button>
            </form>
        </div>
    @endif
    </div>
</aside>
