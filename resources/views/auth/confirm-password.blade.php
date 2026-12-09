<x-guest-layout :title="__('Confirm password')">
    <h1 class="text-xl font-semibold text-ink mb-4">{{ __('Confirm password') }}</h1>

    <p class="mb-4 text-sm text-muted">
        {{ __('This is a secure area of the application. Please confirm your password before continuing.') }}
    </p>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <div>
            <x-label for="password" :value="__('Password')" />
            <x-input id="password" type="password" name="password" :error="$errors->has('password')" required autocomplete="current-password" />
            <x-field-error :messages="$errors->get('password')" />
        </div>

        <div class="flex justify-end">
            <x-button type="submit" :full-mobile="true">
                {{ __('Confirm') }}
            </x-button>
        </div>
    </form>
</x-guest-layout>
