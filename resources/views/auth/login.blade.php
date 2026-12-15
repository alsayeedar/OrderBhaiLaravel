<x-wizard-auth-layout
    :title="__('Log in')"
    :header-action-href="route('register')"
    :header-action-label="__('Create your shop')"
    grid-class="items-stretch md:grid-cols-2"
>
    <!-- Left panel -->
    <section class="hidden flex-col justify-between rounded-[22px] bg-wizard p-8 text-white md:flex" aria-hidden="false">
        <div>
            <h2 class="text-3xl font-medium leading-tight tracking-[-0.02em]">
                <span class="wz-hl-w">{{ __('Welcome back.') }}</span><br>
                <span class="mt-2 inline-block">{{ __('Your orders, parcels and cash are waiting.') }}</span>
            </h2>
            <p class="mt-5 max-w-xs text-[0.8rem] leading-relaxed text-white/70">
                {{ __('Log in to see what is on its way, what your couriers owe you, and which orders need your attention today.') }}
            </p>
        </div>

        <svg viewBox="0 0 440 300" class="mx-auto mt-8 w-full max-w-[380px]" fill="none" stroke="#fff" aria-hidden="true">
            <ellipse cx="220" cy="165" rx="185" ry="58" transform="rotate(-16 220 165)" stroke-opacity=".5" stroke-width="1.2" />
            <ellipse cx="220" cy="165" rx="158" ry="41" transform="rotate(-16 220 165)" stroke-opacity=".5" stroke-width="1.2" />
            <path d="M220 82l76 35-76 35-76-35z" fill="#c4f94f" stroke="#1b1b1b" stroke-width="2.5" stroke-linejoin="round" />
            <path d="M144 117v82l76 35v-82z" fill="#fff" stroke="#1b1b1b" stroke-width="2.5" stroke-linejoin="round" />
            <path d="M296 117v82l-76 35v-82z" fill="#1b1b1b" stroke="#fff" stroke-width="2" stroke-linejoin="round" />
            <circle cx="356" cy="48" r="19" fill="#c4f94f" stroke="none" />
            <text x="356" y="56" text-anchor="middle" font-size="21" fill="#1b1b1b" stroke="none" font-family="Space Grotesk, sans-serif">৳</text>
            <circle cx="90" cy="60" r="8" fill="#c4f94f" stroke="none" />
            <circle cx="388" cy="150" r="5" fill="#fff" stroke="none" />
            <path d="M64 200c1 7 5 11 12 12-7 1-11 5-12 12-1-7-5-11-12-12 7-1 11-5 12-12z" fill="#c4f94f" stroke="none" />
        </svg>
    </section>

    <!-- Form -->
    <section class="flex items-center">
        <div class="w-full rounded-[22px] border-[1.5px] border-b-[6px] border-wizard bg-white p-6 md:p-9">
            <h1 class="text-[1.9rem] font-medium leading-tight tracking-[-0.02em]">
                <span class="wz-hl">{{ __('Log in') }}</span>
            </h1>
            <p class="mt-4 text-[0.8rem] leading-relaxed">{{ __('Enter your email and password to open your shop.') }}</p>

            <x-auth-session-status class="mt-4" :status="session('status')" />

            <form id="login-form" class="mt-7 space-y-5" action="{{ route('login') }}" method="POST" novalidate>
                @csrf

                <div
                    id="err"
                    role="alert"
                    class="{{ $errors->any() ? '' : 'hidden ' }}rounded-[10px] border-[1.5px] border-wizard bg-lime/40 px-4 py-3 text-[0.8rem] font-medium text-wizard"
                >
                    @if ($errors->any())
                        {{ $errors->first() }}
                    @endif
                </div>

                <div>
                    <label class="wz-lbl" for="email">{{ __('Email') }}</label>
                    <input
                        class="wz-field {{ $errors->has('email') ? 'wz-field-error' : '' }}"
                        id="email"
                        name="email"
                        type="email"
                        value="{{ old('email') }}"
                        autocomplete="username"
                        placeholder="you@example.com"
                        required
                        autofocus
                    >
                </div>

                <div>
                    <div class="flex items-center justify-between">
                        <label class="wz-lbl" for="password">{{ __('Password') }}</label>
                        @if (Route::has('password.request'))
                            <a href="{{ route('password.request') }}" class="mb-2 font-mono text-[11px] underline underline-offset-4">
                                {{ __('Forgot password?') }}
                            </a>
                        @endif
                    </div>
                    <div class="relative">
                        <input
                            class="wz-field pr-16 {{ $errors->has('password') ? 'wz-field-error' : '' }}"
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            placeholder="{{ __('Your password') }}"
                            required
                        >
                        <button
                            type="button"
                            id="toggle"
                            aria-label="{{ __('Show password') }}"
                            aria-pressed="false"
                            class="absolute right-2 top-1/2 -translate-y-1/2 rounded-md px-2 py-1 font-mono text-[11px] underline underline-offset-4 cursor-pointer"
                        >
                            {{ __('Show') }}
                        </button>
                    </div>
                </div>

                <label for="remember_me" class="flex cursor-pointer items-center gap-3 text-[0.8rem]">
                    <input id="remember_me" type="checkbox" name="remember" class="h-[18px] w-[18px] accent-wizard rounded">
                    <span>{{ __('Keep me logged in on this device') }}</span>
                </label>

                <button type="submit" class="wz-btn-dark w-full py-3.5">{{ __('Log in') }}</button>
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

                <div class="mt-6 pt-5 border-t border-wizard/15" x-data="">
                    <button
                        type="button"
                        class="wz-btn-line w-full"
                        @click="$dispatch('open-modal', 'demo-accounts')"
                    >
                        {{ __('Demo accounts') }}
                    </button>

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

            <p class="mt-7 border-t border-wizard/15 pt-6 text-center text-[0.8rem]">
                {{ __('New to OrderBhai?') }}
                <a href="{{ route('register') }}" class="font-semibold underline underline-offset-4">{{ __('Create your shop') }}</a>
            </p>
        </div>
    </section>

    <script>
        (function () {
            const pw = document.getElementById('password');
            const tg = document.getElementById('toggle');
            const err = document.getElementById('err');
            const form = document.getElementById('login-form');

            tg.addEventListener('click', () => {
                const show = pw.type === 'password';
                pw.type = show ? 'text' : 'password';
                tg.textContent = show ? @js(__('Hide')) : @js(__('Show'));
                tg.setAttribute('aria-pressed', show);
                tg.setAttribute('aria-label', show ? @js(__('Hide password')) : @js(__('Show password')));
            });

            form.addEventListener('submit', (e) => {
                const email = document.getElementById('email');
                let msg = '';
                if (!email.value.trim()) msg = @js(__('Enter your email address.'));
                else if (!email.checkValidity()) msg = @js(__('Enter an email like name@example.com.'));
                else if (!pw.value) msg = @js(__('Enter your password.'));

                if (msg) {
                    e.preventDefault();
                    err.textContent = msg;
                    err.classList.remove('hidden');
                    (!email.value || !email.checkValidity() ? email : pw).focus();
                }
            });
        })();
    </script>
</x-wizard-auth-layout>
