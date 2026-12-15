<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('landing.meta_title') }}</title>
        <meta name="description" content="{{ __('landing.meta_description') }}">

        <meta property="og:title" content="{{ __('landing.meta_title') }}">
        <meta property="og:description" content="{{ __('landing.meta_description') }}">
        <meta property="og:type" content="website">
        <meta property="og:image" content="{{ asset('images/og-image.png') }}">

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600&family=Space+Grotesk:wght@400;500;600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="ob-wizard">
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-50 focus:rounded focus:bg-wizard focus:px-4 focus:py-2 focus:text-white">
            {{ __('landing.skip_to_content') }}
        </a>

        <div class="mx-auto max-w-[1100px] px-5 pb-10 md:px-12">
            <!-- Header -->
            <header class="flex items-center justify-between gap-4 py-7">
                <a href="{{ route('landing') }}" class="flex items-center gap-2 text-lg font-semibold text-wizard shrink-0">
                    <svg width="22" height="22" viewBox="0 0 22 22" aria-hidden="true">
                        <path d="M11 0c1 6 5 10 11 11-6 1-10 5-11 11-1-6-5-10-11-11C6 10 10 6 11 0z" fill="#1b1b1b" />
                    </svg>OrderBhai
                </a>

                <nav class="hidden gap-8 font-mono text-xs md:flex" aria-label="{{ __('Primary navigation') }}">
                    <a href="#features" class="hover:underline underline-offset-4">{{ __('landing.nav.features') }}</a>
                    <a href="#how" class="hover:underline underline-offset-4">{{ __('landing.nav.how_it_works') }}</a>
                    <a href="#plans" class="hover:underline underline-offset-4">{{ __('landing.nav.plans') }}</a>
                    <a href="#faq" class="hover:underline underline-offset-4">{{ __('landing.nav.faq') }}</a>
                </nav>

                <div class="flex items-center gap-3 sm:gap-4">
                    <form method="POST" action="{{ route('locale.update') }}" class="flex items-center gap-2 font-mono text-xs">
                        @csrf
                        <button
                            type="submit"
                            name="locale"
                            value="en"
                            class="min-h-[36px] px-1 cursor-pointer {{ app()->getLocale() === 'en' ? 'border-b-2 border-wizard font-bold text-wizard' : 'text-wizard/50 hover:text-wizard' }}"
                        >
                            EN
                        </button>
                        <button
                            type="submit"
                            name="locale"
                            value="bn"
                            class="min-h-[36px] px-1 cursor-pointer {{ app()->getLocale() === 'bn' ? 'border-b-2 border-wizard font-bold text-wizard' : 'text-wizard/50 hover:text-wizard' }}"
                        >
                            BN
                        </button>
                    </form>

                    @auth
                        <a href="{{ auth()->user()->is_super_admin ? route('admin.dashboard') : route('dashboard') }}" class="wz-btn-line">
                            {{ __('landing.nav.dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="hidden sm:inline-flex font-mono text-xs text-wizard hover:underline underline-offset-4">
                            {{ __('landing.nav.login') }}
                        </a>
                        <a href="{{ route('register') }}" class="wz-btn-line">{{ __('landing.nav.cta') }}</a>
                    @endauth
                </div>
            </header>

            <main id="main">
                <!-- Hero -->
                <section class="grid items-center gap-8 pb-16 pt-6 md:grid-cols-2 md:pb-20">
                    <div>
                        <h1 class="max-w-md text-[clamp(2.1rem,4.4vw,3.2rem)] font-medium leading-[1.12] tracking-[-0.02em]">
                            {{ __('landing.hero.headline') }}
                        </h1>
                        <p class="mt-6 max-w-sm text-[0.8rem] leading-relaxed">
                            {{ __('landing.hero.subline') }}
                        </p>

                        <div class="mt-7 flex flex-wrap items-center gap-3">
                            <a href="{{ route('register') }}" class="wz-btn-dark">{{ __('landing.hero.cta_primary') }}</a>
                            @if (config('orderbhai.demo_mode'))
                                <form method="POST" action="{{ route('demo.login') }}">
                                    @csrf
                                    <button type="submit" class="wz-btn-line">{{ __('landing.hero.cta_demo') }}</button>
                                </form>
                            @endif
                        </div>

                        <p class="mt-3 font-mono text-[11px] text-wizard/60">
                            {{ __('landing.hero.note') }}
                        </p>
                    </div>

                    <svg viewBox="0 0 440 340" class="mx-auto w-full max-w-[470px]" fill="none" stroke="#1b1b1b" role="img" aria-label="{{ __('Illustration of a parcel surrounded by orbiting icons for payment, delivery and location') }}">
                        <ellipse cx="225" cy="195" rx="185" ry="62" transform="rotate(-16 225 195)" stroke-width="1.2" />
                        <ellipse cx="225" cy="195" rx="158" ry="44" transform="rotate(-16 225 195)" stroke-width="1.2" />
                        <path d="M225 105l78 36-78 36-78-36z" fill="#c4f94f" stroke-width="2.5" stroke-linejoin="round" />
                        <path d="M147 141v84l78 36v-84z" fill="#fff" stroke-width="2.5" stroke-linejoin="round" />
                        <path d="M303 141v84l-78 36v-84z" fill="#1b1b1b" stroke-width="2.5" stroke-linejoin="round" />
                        <path d="M176 128l20-10 78 36-20 10z" fill="#fff" stroke-width="2" stroke-linejoin="round" />
                        <path d="M160 175h40M160 192h26" stroke-width="2" transform="rotate(25 180 183)" />
                        <circle cx="352" cy="62" r="20" fill="#1b1b1b" />
                        <text x="352" y="70" text-anchor="middle" font-size="22" fill="#fff" stroke="none" font-family="Space Grotesk, sans-serif">৳</text>
                        <circle cx="398" cy="110" r="17" fill="#c4f94f" stroke-width="1.5" />
                        <path d="M390 110l6 6 11-12" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                        <circle cx="395" cy="192" r="18" fill="#1b1b1b" />
                        <path d="M395 182a7 7 0 0 1 7 7c0 6-7 13-7 13s-7-7-7-13a7 7 0 0 1 7-7z" fill="#c4f94f" stroke="none" />
                        <circle cx="395" cy="189" r="2.5" fill="#1b1b1b" stroke="none" />
                        <circle cx="92" cy="72" r="10" fill="#1b1b1b" />
                        <circle cx="142" cy="102" r="6" fill="#c4f94f" stroke-width="1.2" />
                        <circle cx="330" cy="288" r="4" fill="#c4f94f" stroke="none" />
                        <path d="M70 236c1 8 6 13 14 14-8 1-13 6-14 14-1-8-6-13-14-14 8-1 13-6 14-14z" fill="#1b1b1b" stroke="none" />
                        <path d="M300 270c1 4 3 6 7 7-4 1-6 3-7 7-1-4-3-6-7-7 4-1 6-3 7-7z" fill="#1b1b1b" stroke="none" />
                    </svg>
                </section>

                <!-- Where orders come from -->
                <section class="flex flex-wrap items-center justify-between gap-x-8 gap-y-4 py-8 text-xl text-wizard/80" aria-label="{{ __('landing.channels_label') }}">
                    <span class="font-bold tracking-tight">{{ __('landing.channels.0') }}</span>
                    <span class="italic">{{ __('landing.channels.1') }}</span>
                    <span class="font-mono text-lg font-bold">{{ __('landing.channels.2') }}</span>
                    <span class="font-semibold tracking-tight">{{ __('landing.channels.3') }}</span>
                    <span class="font-mono text-lg">{{ __('landing.channels.4') }}</span>
                </section>

                <!-- Features -->
                <section id="features" class="pt-14 md:pt-20">
                    <div class="flex flex-col gap-4 md:flex-row md:items-center md:gap-8">
                        <h2 class="wz-sec-tag w-fit">{{ __('landing.features.tag') }}</h2>
                        <p class="max-w-md text-[0.8rem] leading-relaxed">{{ __('landing.features.subline') }}</p>
                    </div>

                    <div class="mt-10 grid gap-5 md:grid-cols-2">
                        @foreach (__('landing.features.items') as $index => $feature)
                            @php
                                $isDark = ($feature['theme'] ?? 'white') === 'dark';
                            @endphp
                            <article class="{{ $isDark ? 'wz-card-b' : 'wz-card-w' }}">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="max-w-[10rem] text-lg font-medium leading-snug">
                                        <span class="{{ $isDark ? 'wz-hl-w' : 'wz-hl' }}">{{ $feature['title'] }}</span>
                                    </h3>

                                    @if ($index === 0)
                                        <svg viewBox="0 0 130 100" class="h-24 w-32 shrink-0 text-wizard" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                                            <rect x="28" y="14" width="72" height="62" rx="6" />
                                            <path d="M40 32h8M56 32h32M40 47h8M56 47h24M40 62h8M56 62h28" />
                                            <path d="M110 22l3 7 7 3-7 3-3 7-3-7-7-3 7-3z" fill="currentColor" />
                                            <circle cx="18" cy="70" r="4" />
                                        </svg>
                                    @elseif ($index === 1)
                                        <svg viewBox="0 0 130 100" class="h-24 w-32 shrink-0 text-white" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                                            <path d="M50 32l26-12 26 12v32L76 76 50 64z" />
                                            <path d="M50 32l26 12 26-12M76 44v32" />
                                            <path d="M14 40h24M6 52h32M18 64h20" />
                                            <circle cx="110" cy="24" r="5" />
                                        </svg>
                                    @elseif ($index === 2)
                                        <svg viewBox="0 0 130 100" class="h-24 w-32 shrink-0 text-white" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                                            <circle cx="62" cy="50" r="28" />
                                            <circle cx="62" cy="50" r="20" />
                                            <text x="62" y="59" font-size="24" text-anchor="middle" fill="currentColor" stroke="none" font-family="Space Grotesk, sans-serif">৳</text>
                                            <path d="M102 30l10 9-10 9M112 39H92" />
                                            <path d="M14 76l10-9 10 9" />
                                        </svg>
                                    @else
                                        <svg viewBox="0 0 130 100" class="h-24 w-32 shrink-0 text-wizard" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true">
                                            <path d="M65 14l38 66H27z" />
                                            <path d="M65 38v22" />
                                            <circle cx="65" cy="70" r="2.2" fill="currentColor" />
                                            <path d="M16 24l3 7 7 3-7 3-3 7-3-7-7-3 7-3z" fill="currentColor" />
                                        </svg>
                                    @endif
                                </div>
                                <a href="#how" class="wz-go">
                                    <span class="grid h-6 w-6 place-items-center rounded-full {{ $isDark ? 'bg-white text-wizard' : 'bg-lime text-wizard' }}">↗</span>
                                    {{ __('landing.features.learn_more') }}
                                </a>
                            </article>
                        @endforeach
                    </div>

                    <p class="mt-6 font-mono text-[11px] text-wizard/70">{{ __('landing.features.footnote') }}</p>
                </section>

                <!-- CTA band -->
                <section class="mt-16 grid items-center gap-6 rounded-[22px] bg-mist px-7 py-8 md:grid-cols-[1.2fr_1fr] md:px-10">
                    <div>
                        <h2 class="text-lg font-medium">{{ __('landing.cta_band.headline') }}</h2>
                        <p class="mt-3 max-w-xs text-[0.78rem] leading-relaxed">{{ __('landing.cta_band.body') }}</p>
                        <a href="{{ route('register') }}" class="wz-btn-dark mt-6">{{ __('landing.cta_band.cta') }}</a>
                    </div>
                    <svg viewBox="0 0 220 150" class="mx-auto w-full max-w-[260px]" fill="none" aria-hidden="true">
                        <ellipse cx="110" cy="75" rx="95" ry="26" stroke="#bdbdbd" stroke-width="1.5" />
                        <ellipse cx="110" cy="75" rx="78" ry="17" stroke="#bdbdbd" stroke-width="1.5" />
                        <circle cx="110" cy="62" r="30" fill="#1b1b1b" />
                        <ellipse cx="100" cy="60" rx="3.5" ry="7" fill="#fff" />
                        <ellipse cx="120" cy="60" rx="3.5" ry="7" fill="#fff" />
                        <path d="M160 36l7 14 15-7-7 15 14 6-15 5 7 15-15-8-5 14-6-14-15 6 7-14-14-8 15-4-3-15 13 6z" fill="#d6d6d6" />
                        <path d="M82 100c2 10 8 16 18 18-10 2-16 8-18 18-2-10-8-16-18-18 10-2 16-8 18-18z" fill="#c4f94f" />
                    </svg>
                </section>

                <!-- How it works -->
                <section id="how" class="pt-16 md:pt-24">
                    <div class="flex flex-col gap-4 md:flex-row md:items-center md:gap-8">
                        <h2 class="wz-sec-tag w-fit">{{ __('landing.how.tag') }}</h2>
                        <p class="max-w-md text-[0.8rem] leading-relaxed">{{ __('landing.how.subline') }}</p>
                    </div>
                    <div class="mt-10 grid rounded-[22px] bg-wizard text-white md:grid-cols-3 md:divide-x md:divide-white/25">
                        @foreach (__('landing.how.steps') as $stepIndex => $step)
                            <div class="{{ $stepIndex > 0 ? 'border-t border-white/25 md:border-t-0 ' : '' }}p-7">
                                <p class="text-[0.78rem] leading-relaxed">{{ $step['body'] }}</p>
                                <p class="wz-go mt-5 text-lime">{{ $step['label'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>

                <!-- Plans -->
                <section id="plans" class="pt-16 md:pt-24">
                    <div class="flex flex-col gap-4 md:flex-row md:items-center md:gap-8">
                        <h2 class="wz-sec-tag w-fit">{{ __('landing.plans.tag') }}</h2>
                        <p class="max-w-md text-[0.8rem] leading-relaxed">{{ __('landing.plans.subline') }}</p>
                    </div>

                    <div class="mt-10 grid gap-5 md:grid-cols-3">
                        @foreach ($plans as $plan)
                            @php
                                $isBasic = $plan->slug === 'basic';
                            @endphp
                            <div class="{{ $isBasic ? 'wz-card-b' : 'wz-card-w' }}">
                                <div>
                                    <h3 class="text-lg font-medium">
                                        <span class="{{ $isBasic ? 'wz-hl-w' : 'wz-hl' }}">{{ $plan->name }}</span>
                                        @if ($isBasic)
                                            <span class="ml-1 font-mono text-[10px] text-lime">{{ __('landing.plans.good_for_growing') }}</span>
                                        @endif
                                    </h3>

                                    <p class="mt-4 text-4xl font-medium tabular-nums">
                                        ৳{{ number_format((float) $plan->price_bdt, 0) }}<span class="font-mono text-xs font-normal"> / {{ __('landing.plans.per_month') }}</span>
                                    </p>

                                    <ul class="mt-5 space-y-2 text-[0.8rem]">
                                        <li>
                                            <span class="{{ $isBasic ? 'text-lime' : '' }}">✓</span>
                                            {{ $plan->order_limit !== null ? __('landing.plans.orders_per_month', ['count' => $plan->order_limit]) : __('landing.plans.unlimited_orders') }}
                                        </li>
                                        <li>
                                            <span class="{{ $isBasic ? 'text-lime' : '' }}">✓</span>
                                            {{ $plan->product_limit !== null ? __('landing.plans.products_limit', ['count' => $plan->product_limit]) : __('landing.plans.unlimited_products') }}
                                        </li>
                                        <li>
                                            <span class="{{ $isBasic ? 'text-lime' : '' }}">✓</span>
                                            {{ trans_choice('landing.plans.team_member', $plan->user_limit, ['count' => $plan->user_limit]) }}
                                        </li>
                                        @if ($plan->hasFeature('courier'))
                                            <li><span class="{{ $isBasic ? 'text-lime' : '' }}">✓</span> {{ __('landing.plans.courier_row') }}</li>
                                            <li><span class="{{ $isBasic ? 'text-lime' : '' }}">✓</span> {{ __('landing.plans.cod_row') }}</li>
                                        @endif
                                        @if ($plan->hasFeature('storefront'))
                                            <li><span class="{{ $isBasic ? 'text-lime' : '' }}">✓</span> {{ __('landing.plans.storefront_row') }}</li>
                                        @endif
                                        @if ($plan->hasFeature('reports'))
                                            <li><span class="{{ $isBasic ? 'text-lime' : '' }}">✓</span> {{ __('landing.plans.reports_row') }}</li>
                                        @endif
                                    </ul>
                                </div>

                                <a href="{{ route('register', ['plan' => $plan->slug]) }}" class="{{ $isBasic ? 'wz-btn-lime' : 'wz-btn-dark' }} mt-6">
                                    {{ $plan->slug === 'free' ? __('landing.plans.start_free') : __('landing.plans.choose', ['plan' => $plan->name]) }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                </section>

                <!-- FAQ -->
                <section id="faq" class="pt-16 md:pt-24">
                    <div class="flex flex-col gap-4 md:flex-row md:items-center md:gap-8">
                        <h2 class="wz-sec-tag w-fit">{{ __('landing.faq.tag') }}</h2>
                        <p class="max-w-md text-[0.8rem] leading-relaxed">{{ __('landing.faq.subline') }}</p>
                    </div>
                    <div class="mt-8 rounded-[22px] bg-mist px-6 py-2 md:px-10">
                        @foreach (__('landing.faq.items') as $faqItem)
                            <details class="group {{ ! $loop->last ? 'border-b border-wizard/15 ' : '' }}py-5">
                                <summary class="flex cursor-pointer list-none items-center justify-between gap-6 font-medium [&::-webkit-details-marker]:hidden">
                                    <span>{{ $faqItem['q'] }}</span>
                                    <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-lime font-mono text-sm transition group-open:rotate-45">+</span>
                                </summary>
                                <p class="mt-3 max-w-xl text-[0.8rem] leading-relaxed">{{ $faqItem['a'] }}</p>
                            </details>
                        @endforeach
                    </div>
                </section>
            </main>

            <!-- Footer -->
            <footer class="mt-16 flex flex-col gap-5 border-t border-wizard/15 pt-8 font-mono text-[11px] md:flex-row md:items-center md:justify-between">
                <div class="flex items-center gap-2 font-grotesk text-base font-semibold text-wizard">
                    <svg width="18" height="18" viewBox="0 0 22 22" aria-hidden="true">
                        <path d="M11 0c1 6 5 10 11 11-6 1-10 5-11 11-1-6-5-10-11-11C6 10 10 6 11 0z" fill="#1b1b1b" />
                    </svg>OrderBhai
                </div>
                <p class="text-wizard/70">{{ __('landing.footer.credit') }}</p>
                <nav class="flex gap-6" aria-label="{{ __('Footer navigation') }}">
                    <a href="#plans" class="hover:underline underline-offset-4">{{ __('landing.nav.plans') }}</a>
                    <a href="#faq" class="hover:underline underline-offset-4">{{ __('landing.nav.faq') }}</a>
                    @auth
                        <a href="{{ auth()->user()->is_super_admin ? route('admin.dashboard') : route('dashboard') }}" class="hover:underline underline-offset-4">{{ __('landing.nav.dashboard') }}</a>
                    @else
                        <a href="{{ route('login') }}" class="hover:underline underline-offset-4">{{ __('landing.nav.login') }}</a>
                    @endauth
                </nav>
            </footer>
        </div>
    </body>
</html>
