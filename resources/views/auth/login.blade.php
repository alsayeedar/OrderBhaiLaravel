<x-guest-layout :title="__('Log in')">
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

    @if (app()->environment(['local', 'testing']) || config('orderbhai.demo_mode'))
        @php
            $demoAccounts = [
                ['role' => 'Super admin', 'workspace' => 'Platform', 'email' => 'admin@orderbhai.test'],
                ['role' => 'Owner', 'workspace' => 'House of Ahmed', 'email' => 'owner@orderbhai.test'],
                ['role' => 'Manager', 'workspace' => 'House of Ahmed', 'email' => 'manager@orderbhai.test'],
                ['role' => 'Staff', 'workspace' => 'House of Ahmed', 'email' => 'staff@orderbhai.test'],
                ['role' => 'Packer', 'workspace' => 'House of Ahmed', 'email' => 'packer@orderbhai.test'],
                ['role' => 'Owner', 'workspace' => 'Sadia Crafts', 'email' => 'sadia@orderbhai.test'],
                ['role' => 'Staff', 'workspace' => 'Sadia Crafts', 'email' => 'sadia-staff@orderbhai.test'],
            ];
        @endphp

        <div class="mt-6 pt-5 border-t border-line" x-data="">
            <x-button
                type="button"
                variant="secondary"
                class="w-full"
                @click="$dispatch('open-modal', 'demo-accounts')"
            >
                {{ __('Demo accounts') }}
            </x-button>

            <x-modal
                name="demo-accounts"
                :title="__('One-click demo login')"
                :description="__('Password for all accounts: password')"
            >
                <div class="divide-y divide-line border-t border-b border-line max-h-[60vh] overflow-y-auto">
                    @foreach ($demoAccounts as $account)
                        <form method="POST" action="{{ route('login.demo') }}" class="py-3 flex items-center justify-between gap-3">
                            @csrf
                            <input type="hidden" name="email" value="{{ $account['email'] }}">

                            <div class="min-w-0">
                                <p class="text-sm font-medium text-ink">
                                    {{ $account['role'] }} &middot; <span class="text-muted font-normal">{{ $account['workspace'] }}</span>
                                </p>
                                <p class="text-xs text-muted truncate">{{ $account['email'] }}</p>
                            </div>

                            <x-button type="submit" variant="secondary" class="shrink-0 min-h-[36px] px-3 text-xs">
                                {{ __('Log in') }}
                            </x-button>
                        </form>
                    @endforeach
                </div>

                <x-slot:actions>
                    <x-button type="button" variant="tertiary" @click="$dispatch('close')">{{ __('Close') }}</x-button>
                </x-slot:actions>
            </x-modal>
        </div>
    @endif
</x-guest-layout>
