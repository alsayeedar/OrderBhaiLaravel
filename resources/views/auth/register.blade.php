<x-wizard-auth-layout
    :title="__('Create your shop')"
    :header-action-href="route('login')"
    :header-action-label="__('Log in')"
    grid-class="items-start md:grid-cols-[0.8fr_1.2fr]"
>
    <!-- Left panel -->
    <section class="hidden flex-col justify-between rounded-[22px] bg-wizard p-8 text-white md:sticky md:top-6 md:flex md:min-h-[560px]">
        <div>
            <h2 class="text-3xl font-medium leading-tight tracking-[-0.02em]">
                <span class="wz-hl-w">{{ __('Start your shop') }}</span><br>
                <span class="mt-2 inline-block">{{ __('in a few minutes.') }}</span>
            </h2>
            <ul class="mt-8 space-y-4 text-[0.85rem]">
                <li class="flex gap-3">
                    <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-lime text-wizard">✓</span>
                    <span>{{ __('50 free orders every month, no card needed') }}</span>
                </li>
                <li class="flex gap-3">
                    <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-lime text-wizard">✓</span>
                    <span>{{ __('A private workspace for your shop only') }}</span>
                </li>
                <li class="flex gap-3">
                    <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-lime text-wizard">✓</span>
                    <span>{{ __('Add managers, staff and packers any time') }}</span>
                </li>
                <li class="flex gap-3">
                    <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-lime text-wizard">✓</span>
                    <span>{{ __('Change or cancel your plan whenever you like') }}</span>
                </li>
            </ul>
        </div>

        <svg viewBox="0 0 300 120" class="mt-8 w-full" fill="none" stroke="#fff" aria-hidden="true">
            <ellipse cx="150" cy="70" rx="135" ry="30" stroke-opacity=".5" stroke-width="1.2" />
            <ellipse cx="150" cy="70" rx="110" ry="20" stroke-opacity=".5" stroke-width="1.2" />
            <circle cx="150" cy="52" r="26" fill="#c4f94f" stroke="none" />
            <ellipse cx="141" cy="50" rx="3.2" ry="6.5" fill="#1b1b1b" stroke="none" />
            <ellipse cx="159" cy="50" rx="3.2" ry="6.5" fill="#1b1b1b" stroke="none" />
            <path d="M250 30c1 6 4 9 10 10-6 1-9 4-10 10-1-6-4-9-10-10 6-1 9-4 10-10z" fill="#fff" stroke="none" />
            <circle cx="40" cy="36" r="6" fill="#c4f94f" stroke="none" />
        </svg>
    </section>

    <!-- Form -->
    <section>
        <div class="rounded-[22px] border-[1.5px] border-b-[6px] border-wizard bg-white p-6 md:p-9">
            <h1 class="text-[1.9rem] font-medium leading-tight tracking-[-0.02em]">
                <span class="wz-hl">{{ __('Create your shop') }}</span>
            </h1>
            <p class="mt-4 text-[0.8rem] leading-relaxed">
                {{ __('Tell us about your shop and set up your owner account. You can add your team later.') }}
            </p>

            @if (isset($selectedPlan) && (float) $selectedPlan->price_bdt > 0)
                <p class="mt-4 rounded-[10px] border-[1.5px] border-wizard bg-lime/30 px-4 py-3 text-[0.8rem] font-medium text-wizard">
                    {{ __('Selected plan: :plan. You will confirm it on the next screen.', ['plan' => $selectedPlan->name]) }}
                </p>
            @endif

            @php
                $chosenPlanSlug = old('plan', $selectedPlan?->slug ?? 'free');
            @endphp

            <form id="register-form" class="mt-7 space-y-5" action="{{ route('register') }}" method="POST" novalidate>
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

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="wz-lbl" for="shop">{{ __('Shop name') }}</label>
                        <input
                            class="wz-field {{ $errors->has('shop_name') ? 'wz-field-error' : '' }}"
                            id="shop"
                            name="shop_name"
                            type="text"
                            value="{{ old('shop_name') }}"
                            autocomplete="organization"
                            placeholder="Demo Boutique"
                            required
                            autofocus
                        >
                    </div>

                    <div>
                        <label class="wz-lbl" for="name">{{ __('Your name') }}</label>
                        <input
                            class="wz-field {{ $errors->has('name') ? 'wz-field-error' : '' }}"
                            id="name"
                            name="name"
                            type="text"
                            value="{{ old('name') }}"
                            autocomplete="name"
                            placeholder="Rahima Akter"
                            required
                        >
                    </div>

                    <div>
                        <label class="wz-lbl" for="phone">{{ __('Phone') }}</label>
                        <input
                            class="wz-field {{ $errors->has('phone') ? 'wz-field-error' : '' }}"
                            id="phone"
                            name="phone"
                            type="tel"
                            inputmode="numeric"
                            value="{{ old('phone') }}"
                            autocomplete="tel"
                            placeholder="01712345678"
                            pattern="01[3-9][0-9]{8}"
                            required
                        >
                        <p class="wz-hint">{{ __('11 digits, starting with 01') }}</p>
                    </div>

                    <div class="sm:col-span-2">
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
                        >
                    </div>

                    <div>
                        <label class="wz-lbl" for="password">{{ __('Password') }}</label>
                        <div class="relative">
                            <input
                                class="wz-field pr-16 {{ $errors->has('password') ? 'wz-field-error' : '' }}"
                                id="password"
                                name="password"
                                type="password"
                                autocomplete="new-password"
                                minlength="8"
                                placeholder="{{ __('At least 8 characters') }}"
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

                    <div>
                        <label class="wz-lbl" for="password_confirmation">{{ __('Confirm password') }}</label>
                        <input
                            class="wz-field {{ $errors->has('password_confirmation') ? 'wz-field-error' : '' }}"
                            id="password_confirmation"
                            name="password_confirmation"
                            type="password"
                            autocomplete="new-password"
                            minlength="8"
                            placeholder="{{ __('Repeat password') }}"
                            required
                        >
                    </div>
                </div>

                @if (isset($plans) && $plans->isNotEmpty())
                    <fieldset>
                        <legend class="wz-lbl">{{ __('Choose a plan') }}</legend>
                        <div class="grid gap-3 sm:grid-cols-3">
                            @foreach ($plans as $plan)
                                <div>
                                    <input
                                        class="peer sr-only"
                                        type="radio"
                                        name="plan"
                                        id="p-{{ $plan->slug }}"
                                        value="{{ $plan->slug }}"
                                        @checked($chosenPlanSlug === $plan->slug)
                                    >
                                    <label class="wz-plan" for="p-{{ $plan->slug }}">
                                        <span class="block font-semibold">{{ $plan->name }}</span>
                                        <span class="mt-1 block text-lg font-medium tabular-nums">৳{{ number_format((float) $plan->price_bdt, 0) }}</span>
                                        <span class="mt-1 block font-mono text-[10px] opacity-70">
                                            {{ $plan->order_limit !== null ? __(':count orders', ['count' => $plan->order_limit]) : __('Unlimited') }}
                                            · {{ trans_choice(':count user|:count users', $plan->user_limit, ['count' => $plan->user_limit]) }}
                                        </span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <p class="wz-hint">{{ __('Paid plans open a simple checkout after you sign up. You can switch plans later.') }}</p>
                    </fieldset>
                @else
                    <input type="hidden" name="plan" value="{{ $chosenPlanSlug }}">
                @endif

                <button type="submit" class="wz-btn-dark w-full py-3.5">{{ __('Create your shop') }}</button>
            </form>

            <p class="mt-7 border-t border-wizard/15 pt-6 text-center text-[0.8rem]">
                {{ __('Already have a shop?') }}
                <a href="{{ route('login') }}" class="font-semibold underline underline-offset-4">{{ __('Log in') }}</a>
            </p>
        </div>
    </section>

    <script>
        (function () {
            const $ = (id) => document.getElementById(id);
            const pw = $('password');
            const pwc = $('password_confirmation');
            const tg = $('toggle');
            const err = $('err');
            const form = $('register-form');

            tg.addEventListener('click', () => {
                const show = pw.type === 'password';
                pw.type = show ? 'text' : 'password';
                pwc.type = show ? 'text' : 'password';
                tg.textContent = show ? @js(__('Hide')) : @js(__('Show'));
                tg.setAttribute('aria-pressed', show);
                tg.setAttribute('aria-label', show ? @js(__('Hide password')) : @js(__('Show password')));
            });

            const planParam = new URLSearchParams(location.search).get('plan');
            const planEl = planParam ? $('p-' + planParam) : null;
            if (planEl) planEl.checked = true;

            form.addEventListener('submit', (e) => {
                const checks = [
                    ['shop', (v) => v.trim().length > 0, @js(__('Enter your shop name.'))],
                    ['name', (v) => v.trim().length > 0, @js(__('Enter your name.'))],
                    ['phone', (v, el) => el.checkValidity(), @js(__('Enter a phone number like 01712345678.'))],
                    ['email', (v, el) => v.trim().length > 0 && el.checkValidity(), @js(__('Enter an email like name@example.com.'))],
                    ['password', (v) => v.length >= 8, @js(__('Use a password with at least 8 characters.'))],
                    ['password_confirmation', (v) => v === pw.value, @js(__('Passwords do not match.'))],
                ];
                for (const [id, ok, msg] of checks) {
                    const el = $(id);
                    if (!ok(el.value, el)) {
                        e.preventDefault();
                        err.textContent = msg;
                        err.classList.remove('hidden');
                        el.focus();
                        return;
                    }
                }
            });
        })();
    </script>
</x-wizard-auth-layout>
