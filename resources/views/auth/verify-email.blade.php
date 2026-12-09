<x-guest-layout :title="__('Verify email')">
    <h1 class="text-xl font-semibold text-ink mb-4">{{ __('Verify email') }}</h1>

    <p class="mb-4 text-sm text-muted">
        {{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}
    </p>

    @if (session('status') == 'verification-link-sent')
        <x-notice class="mb-4">
            {{ __('A new verification link has been sent to the email address you provided during registration.') }}
        </x-notice>
    @endif

    <div class="mt-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-button type="submit" :full-mobile="true">
                {{ __('Resend Verification Email') }}
            </x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit" class="btn-tertiary">
                {{ __('Log Out') }}
            </button>
        </form>
    </div>
</x-guest-layout>
