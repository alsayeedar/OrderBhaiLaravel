<x-guest-layout :title="__('Reset password')">
    <h1 class="text-xl font-semibold text-ink mb-4">{{ __('Reset password') }}</h1>

    <p class="mb-4 text-sm text-muted">
        {{ __('Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one.') }}
    </p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" type="email" name="email" :value="old('email')" :error="$errors->has('email')" required autofocus />
            <x-field-error :messages="$errors->get('email')" />
        </div>

        <div class="flex justify-end">
            <x-button type="submit" :full-mobile="true">
                {{ __('Email Password Reset Link') }}
            </x-button>
        </div>
    </form>
</x-guest-layout>
