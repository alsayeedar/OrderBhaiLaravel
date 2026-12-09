<x-guest-layout :title="__('Create your shop')">
    <h1 class="text-xl font-semibold text-ink mb-4">{{ __('Create your shop') }}</h1>

    @if (isset($selectedPlan) && (float) $selectedPlan->price_bdt > 0)
        <div class="mb-4">
            <x-notice>
                {{ __('Selected plan: :plan. You will confirm it on the next screen.', ['plan' => $selectedPlan->name]) }}
            </x-notice>
        </div>
    @endif

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="plan" value="{{ old('plan', $selectedPlan?->slug ?? 'free') }}">

        <div>
            <x-label for="shop_name" :value="__('Shop name')" />
            <x-input id="shop_name" type="text" name="shop_name" :value="old('shop_name')" :error="$errors->has('shop_name')" required autofocus autocomplete="organization" />
            <x-field-error :messages="$errors->get('shop_name')" />
        </div>

        <div>
            <x-label for="name" :value="__('Your name')" />
            <x-input id="name" type="text" name="name" :value="old('name')" :error="$errors->has('name')" required autocomplete="name" />
            <x-field-error :messages="$errors->get('name')" />
        </div>

        <div>
            <x-label for="phone" :value="__('Phone number')" />
            <x-input id="phone" type="tel" name="phone" :value="old('phone')" :error="$errors->has('phone')" placeholder="01712345678" required autocomplete="tel" />
            <p class="mt-1 text-xs text-muted">{{ __('Format: 01XXXXXXXXX') }}</p>
            <x-field-error :messages="$errors->get('phone')" />
        </div>

        <div>
            <x-label for="email" :value="__('Email')" />
            <x-input id="email" type="email" name="email" :value="old('email')" :error="$errors->has('email')" required autocomplete="username" />
            <x-field-error :messages="$errors->get('email')" />
        </div>

        <div>
            <x-label for="password" :value="__('Password')" />
            <x-input id="password" type="password" name="password" :error="$errors->has('password')" required autocomplete="new-password" />
            <x-field-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-label for="password_confirmation" :value="__('Confirm password')" />
            <x-input id="password_confirmation" type="password" name="password_confirmation" :error="$errors->has('password_confirmation')" required autocomplete="new-password" />
            <x-field-error :messages="$errors->get('password_confirmation')" />
        </div>

        <div class="pt-2 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
            <a class="btn-tertiary" href="{{ route('login') }}">
                {{ __('Already registered?') }}
            </a>

            <x-button type="submit" :full-mobile="true">
                {{ __('Create your shop') }}
            </x-button>
        </div>
    </form>
</x-guest-layout>
