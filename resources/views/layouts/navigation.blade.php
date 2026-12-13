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
    $planLine = $plan
        ? ($plan->order_limit !== null
            ? __(':plan plan, :used of :limit orders this month', ['plan' => $plan->name, 'used' => $usedOrders, 'limit' => $plan->order_limit])
            : __(':plan plan, :used orders this month', ['plan' => $plan->name, 'used' => $usedOrders]))
        : __('Free plan');
@endphp

<!-- Mobile top bar -->
<header class="lg:hidden sticky top-0 z-30 bg-paper border-b border-line px-4 h-14 flex items-center justify-between">
    <a href="{{ $user?->is_super_admin ? route('admin.dashboard') : route('dashboard') }}" class="flex items-center shrink-0" aria-label="{{ config('app.name', 'OrderBhai') }}">
        <img
            src="{{ asset('images/orderbhai.gif') }}"
            alt="{{ config('app.name', 'OrderBhai') }}"
            class="h-10 sm:h-11 w-auto -ml-2 block"
        >
    </a>

    <div class="flex items-center gap-2">
        <button
            type="button"
            x-data="{ hasTour: false }"
            @tour:ready.window="hasTour = Boolean($event.detail?.available)"
            x-show="hasTour"
            x-cloak
            @click="mobileMenuOpen = false; $dispatch('start-product-tour')"
            class="btn-secondary min-h-[38px] px-2.5 text-xs"
        >
            {{ __('tour.button') }}
        </button>

        <button
            type="button"
            @click="mobileMenuOpen = !mobileMenuOpen"
            class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-3 border border-ink rounded-md text-sm font-medium text-ink bg-paper"
            :aria-expanded="mobileMenuOpen.toString()"
            aria-label="{{ __('Toggle navigation menu') }}"
        >
            <span x-show="!mobileMenuOpen">{{ __('Menu') }}</span>
            <span x-show="mobileMenuOpen" x-cloak>{{ __('Close') }}</span>
        </button>
    </div>
</header>

<!-- Mobile full-width white panel -->
<div
    x-show="mobileMenuOpen"
    x-cloak
    class="lg:hidden fixed inset-x-0 top-14 bottom-0 z-20 bg-paper border-t border-line flex flex-col justify-between p-4 overflow-y-auto"
>
    <nav class="space-y-1" aria-label="{{ __('Main navigation') }}">
        @foreach ($navItems as $item)
            <a
                href="{{ route($item['route']) }}"
                class="flex items-center h-11 px-3 rounded-md text-base transition-colors duration-120 {{ $item['active'] ? 'bg-ink text-paper font-medium' : 'text-ink hover:bg-surface' }}"
            >
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="pt-4 border-t border-line space-y-3">
        @if ($user && ! $user->is_super_admin)
            <p class="text-xs text-muted">{{ $planLine }}</p>
        @endif
        @if ($user)
            <div class="text-sm font-medium text-ink">
                {{ $user->name }}
                @if ($user->role)
                    <span class="text-xs font-normal text-muted">({{ $user->role->label() }})</span>
                @endif
            </div>
            <div class="flex items-center gap-4">
                <a href="{{ route('profile.edit') }}" class="btn-tertiary min-h-[44px]">{{ __('Profile') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-tertiary min-h-[44px]">{{ __('Log out') }}</button>
                </form>
            </div>
        @endif
    </div>
</div>

<!-- Desktop fixed left sidebar (272px) -->
<aside class="hidden lg:flex lg:flex-col lg:justify-between lg:fixed lg:inset-y-0 lg:left-0 lg:w-[272px] bg-paper border-r border-line">
    <div class="flex flex-col flex-1 min-h-0">
        <div class="h-14 px-4 flex items-center border-b border-line shrink-0">
            <a href="{{ $user?->is_super_admin ? route('admin.dashboard') : route('dashboard') }}" class="flex items-center shrink-0" aria-label="{{ config('app.name', 'OrderBhai') }}">
                <img
                    src="{{ asset('images/orderbhai.gif') }}"
                    alt="{{ config('app.name', 'OrderBhai') }}"
                    class="h-11 w-auto block"
                >
            </a>
        </div>

        <nav class="p-4 space-y-1 overflow-y-auto" aria-label="{{ __('Main navigation') }}">
            @foreach ($navItems as $item)
                <a
                    href="{{ route($item['route']) }}"
                    class="flex items-center h-10 px-3 rounded-md text-base transition-colors duration-120 {{ $item['active'] ? 'bg-ink text-paper font-medium' : 'text-ink hover:bg-surface' }}"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </div>

    <div class="p-4 shrink-0">
        <div class="pt-4 border-t border-line px-3 space-y-2">
            @if ($user && ! $user->is_super_admin)
                <p class="text-xs text-muted">{{ $planLine }}</p>
            @endif
            @if ($user)
                <p class="text-sm font-medium text-ink truncate">{{ $user->name }}</p>
                @if ($user->role)
                    <p class="text-xs text-muted">{{ $user->role->label() }}</p>
                @endif
                <div class="flex items-center gap-4">
                    <a href="{{ route('profile.edit') }}" class="btn-tertiary">{{ __('Profile') }}</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-tertiary">{{ __('Log out') }}</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</aside>
