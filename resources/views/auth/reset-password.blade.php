<x-guest-layout :title="__('Set new password')">
    <h1 class="text-xl font-semibold text-ink mb-6">{{ __('Set new password') }}</h1>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" type="email" name="email" :value="old('email', $request->email)" :error="$errors->has('email')" required autofocus autocomplete="username" />
            <x-field-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-label for="password" :value="__('Password')" />
            <x-input id="password" type="password" name="password" :error="$errors->has('password')" required autocomplete="new-password" />
            <x-field-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-input id="password_confirmation" type="password" name="password_confirmation" :error="$errors->has('password_confirmation')" required autocomplete="new-password" />
            <x-field-error :messages="$errors->get('password_confirmation')" />
        </div>

        <div class="flex justify-end">
            <x-button type="submit" :full-mobile="true">
                {{ __('Reset Password') }}
            </x-button>
        </div>
    </form>
</x-guest-layout>
