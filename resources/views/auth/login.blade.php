<x-guest-layout>
    <h1 class="text-xl font-semibold text-ink mb-6">{{ __('Log in') }}</h1>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" type="email" name="email" :value="old('email')" :error="$errors->has('email')" required autofocus autocomplete="username" />
            <x-field-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-label for="password" :value="__('Password')" />
            <x-input id="password" type="password" name="password" :error="$errors->has('password')" required autocomplete="current-password" />
            <x-field-error :messages="$errors->get('password')" />
        </div>

        <div>
            <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer min-h-[44px] sm:min-h-0">
                <input id="remember_me" type="checkbox" class="ob-checkbox" name="remember">
                <span class="text-sm text-ink">{{ __('Remember me') }}</span>
            </label>
        </div>

        <div class="pt-2 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
            @if (Route::has('password.request'))
                <a class="btn-tertiary" href="{{ route('password.request') }}">
                    {{ __('Forgot your password?') }}
                </a>
            @endif

            <x-button type="submit" :full-mobile="true">
                {{ __('Log in') }}
            </x-button>
        </div>
    </form>
</x-guest-layout>
