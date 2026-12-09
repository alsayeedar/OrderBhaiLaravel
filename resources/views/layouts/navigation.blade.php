@php
    $user = auth()->user();
    $navItems = [
        ['label' => __('Dashboard'), 'route' => 'dashboard', 'active' => request()->routeIs('dashboard')],
    ];
@endphp

<!-- Mobile top bar -->
<header class="lg:hidden sticky top-0 z-30 bg-paper border-b border-line px-4 h-14 flex items-center justify-between">
    <a href="{{ route('dashboard') }}" class="text-lg font-semibold tracking-[-0.01em] text-ink">
        {{ config('app.name', 'OrderBhai') }}
    </a>

    <button
        type="button"
        @click="mobileMenuOpen = !mobileMenuOpen"
        class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-3 border border-ink rounded text-sm font-medium text-ink bg-paper"
        :aria-expanded="mobileMenuOpen.toString()"
        aria-label="{{ __('Toggle navigation menu') }}"
    >
        <span x-show="!mobileMenuOpen">{{ __('Menu') }}</span>
        <span x-show="mobileMenuOpen" x-cloak>{{ __('Close') }}</span>
    </button>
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
                class="flex items-center h-11 px-3 text-base {{ $item['active'] ? 'bg-ink text-paper font-medium' : 'text-ink hover:bg-surface' }}"
            >
                {{ $item['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="pt-4 border-t border-line space-y-3">
        <p class="text-xs text-muted">{{ __('Free plan') }}</p>
        @if ($user)
            <div class="text-sm font-medium text-ink">{{ $user->name }}</div>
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

<!-- Desktop fixed left sidebar (240px) -->
<aside class="hidden lg:flex lg:flex-col lg:justify-between lg:fixed lg:inset-y-0 lg:left-0 lg:w-60 bg-paper border-r border-line p-4">
    <div>
        <div class="px-3 py-2 mb-4">
            <a href="{{ route('dashboard') }}" class="text-xl font-semibold tracking-[-0.01em] text-ink">
                {{ config('app.name', 'OrderBhai') }}
            </a>
        </div>

        <nav class="space-y-1" aria-label="{{ __('Main navigation') }}">
            @foreach ($navItems as $item)
                <a
                    href="{{ route($item['route']) }}"
                    class="flex items-center h-10 px-3 text-base transition-colors duration-120 {{ $item['active'] ? 'bg-ink text-paper font-medium' : 'text-ink hover:bg-surface' }}"
                >
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>
    </div>

    <div class="pt-4 border-t border-line px-3 space-y-2">
        <p class="text-xs text-muted">{{ __('Free plan') }}</p>
        @if ($user)
            <p class="text-sm font-medium text-ink truncate">{{ $user->name }}</p>
            <div class="flex items-center gap-4">
                <a href="{{ route('profile.edit') }}" class="btn-tertiary">{{ __('Profile') }}</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-tertiary">{{ __('Log out') }}</button>
                </form>
            </div>
        @endif
    </div>
</aside>
