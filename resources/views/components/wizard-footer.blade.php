@props([
    'onLanding' => false,
])
<footer {{ $attributes->merge(['class' => 'flex flex-col gap-5 border-t border-wizard/15 font-mono text-xs sm:text-sm md:flex-row md:items-center md:justify-between']) }}>
    <a href="{{ route('landing') }}" class="flex items-center gap-2 font-grotesk text-lg font-semibold text-wizard shrink-0">
        <svg width="20" height="20" viewBox="0 0 22 22" aria-hidden="true">
            <path d="M11 0c1 6 5 10 11 11-6 1-10 5-11 11-1-6-5-10-11-11C6 10 10 6 11 0z" fill="#1b1b1b" />
        </svg>{{ config('app.name', 'OrderBhai') }}
    </a>

    <p class="text-wizard/75">{{ __('landing.footer.credit') }}</p>

    <nav class="flex flex-wrap gap-6" aria-label="{{ __('Footer navigation') }}">
        <a href="{{ $onLanding ? '#plans' : route('landing').'#plans' }}" class="hover:underline underline-offset-4">{{ __('landing.nav.plans') }}</a>
        <a href="{{ $onLanding ? '#faq' : route('landing').'#faq' }}" class="hover:underline underline-offset-4">{{ __('landing.nav.faq') }}</a>
        @auth
            <a href="{{ auth()->user()->is_super_admin ? route('admin.dashboard') : route('dashboard') }}" class="hover:underline underline-offset-4">{{ __('landing.nav.dashboard') }}</a>
        @else
            @if (! request()->routeIs('login'))
                <a href="{{ route('login') }}" class="hover:underline underline-offset-4">{{ __('landing.nav.login') }}</a>
            @endif
            @if (! $onLanding && ! request()->routeIs('register'))
                <a href="{{ route('register') }}" class="hover:underline underline-offset-4">{{ __('landing.nav.cta') }}</a>
            @endif
        @endauth
    </nav>
</footer>
