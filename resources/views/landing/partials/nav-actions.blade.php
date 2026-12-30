@auth
    <a href="{{ auth()->user()->is_super_admin ? route('admin.dashboard') : route('dashboard') }}" class="wz-btn-line">
        {{ __('landing.nav.dashboard') }}
    </a>
@else
    <a href="{{ route('login') }}" class="inline-flex font-mono text-sm text-wizard hover:underline underline-offset-4">
        {{ __('landing.nav.login') }}
    </a>
    <a href="{{ route('register') }}" class="wz-btn-line">{{ __('landing.nav.cta') }}</a>
@endauth
