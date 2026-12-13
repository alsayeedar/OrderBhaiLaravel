<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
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
        <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Noto+Sans+Bengali:wght@400;500;600&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-paper text-ink antialiased">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-ink focus:text-paper focus:px-4 focus:py-2 focus:text-sm">
            {{ __('landing.skip_to_content') }}
        </a>

        <!-- Sticky 64px header -->
        <header class="sticky top-0 z-30 h-16 bg-paper border-b border-line">
            <div class="max-w-[1120px] mx-auto h-full px-6 lg:px-8 flex items-center justify-between gap-4">
                <a href="{{ route('landing') }}" class="flex items-center shrink-0" aria-label="OrderBhai">
                    <img
                        src="{{ asset('images/orderbhai.gif') }}"
                        alt="OrderBhai"
                        class="h-12 sm:h-14 w-auto block"
                    >
                </a>

                <nav class="hidden md:flex items-center gap-6 text-sm" aria-label="{{ __('Primary navigation') }}">
                    <a href="#how-it-works" class="text-ink hover:underline underline-offset-[3px]">{{ __('landing.nav.how_it_works') }}</a>
                    <a href="#plans" class="text-ink hover:underline underline-offset-[3px]">{{ __('landing.nav.plans') }}</a>
                    <a href="#faq" class="text-ink hover:underline underline-offset-[3px]">{{ __('landing.nav.faq') }}</a>
                </nav>

                <div class="flex items-center gap-3 sm:gap-4">
                    <form method="POST" action="{{ route('locale.update') }}" class="flex items-center gap-2 text-sm">
                        @csrf
                        <button
                            type="submit"
                            name="locale"
                            value="en"
                            class="min-h-[44px] sm:min-h-0 px-1 {{ app()->getLocale() === 'en' ? 'border-b-2 border-ink font-medium text-ink' : 'text-muted hover:text-ink' }}"
                        >
                            EN
                        </button>
                        <button
                            type="submit"
                            name="locale"
                            value="bn"
                            class="min-h-[44px] sm:min-h-0 px-1 {{ app()->getLocale() === 'bn' ? 'border-b-2 border-ink font-medium text-ink' : 'text-muted hover:text-ink' }}"
                        >
                            BN
                        </button>
                    </form>

                    @auth
                        <x-button :href="auth()->user()->is_super_admin ? route('admin.dashboard') : route('dashboard')">
                            {{ __('landing.nav.dashboard') }}
                        </x-button>
                    @else
                        <a href="{{ route('login') }}" class="hidden sm:inline-flex btn-tertiary">{{ __('landing.nav.login') }}</a>
                        <x-button :href="route('register')">{{ __('landing.nav.cta') }}</x-button>
                    @endauth
                </div>
            </div>
        </header>

        <main id="main-content">
            <!-- Hero -->
            <section class="max-w-[1120px] mx-auto px-6 lg:px-8 py-16 lg:py-24 border-b border-line">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-8 items-start">
                    <div class="lg:col-span-6">
                        <h1 class="text-[clamp(2.25rem,5vw,3.75rem)] leading-[1.08] font-semibold tracking-[-0.02em] text-ink">
                            {{ __('landing.hero.headline') }}
                        </h1>
                        <p class="mt-6 text-[20px] leading-[30px] text-ink max-w-[60ch]">
                            {{ __('landing.hero.subline') }}
                        </p>

                        <div class="mt-8 flex flex-col sm:flex-row sm:items-center gap-3">
                            <x-button :href="route('register')" :full-mobile="true">{{ __('landing.hero.cta_primary') }}</x-button>
                            <x-button variant="secondary" href="#how-it-works">{{ __('landing.hero.cta_secondary') }}</x-button>
                            @if (config('orderbhai.demo_mode'))
                                <form method="POST" action="{{ route('demo.login') }}">
                                    @csrf
                                    <x-button type="submit" variant="tertiary">{{ __('landing.hero.cta_demo') }}</x-button>
                                </form>
                            @endif
                        </div>

                        <p class="mt-4 text-sm text-muted">
                            {{ __('landing.hero.note') }}
                        </p>
                    </div>

                    <div class="hidden lg:block lg:col-span-1"></div>

                    <div class="lg:col-span-5">
                        @include('landing.partials.order-demo')
                    </div>
                </div>
            </section>

            @include('landing.partials.problem')
            @include('landing.partials.how-it-works')
            @include('landing.partials.product-views')
            @include('landing.partials.features')
            @include('landing.partials.cod-band')
            @include('landing.partials.who-its-for')
            @include('landing.partials.plans', ['plans' => $plans])
            @include('landing.partials.faq')
            @include('landing.partials.final-call')
        </main>

        <footer class="border-t border-line py-10">
            <div class="max-w-[1120px] mx-auto px-6 lg:px-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 text-sm">
                <div class="flex flex-wrap items-center gap-6">
                    <span class="font-semibold text-ink">OrderBhai</span>
                    <a href="#plans" class="text-muted hover:text-ink">{{ __('landing.nav.plans') }}</a>
                    <a href="#faq" class="text-muted hover:text-ink">{{ __('landing.nav.faq') }}</a>
                    <a href="{{ route('login') }}" class="text-muted hover:text-ink">{{ __('landing.nav.login') }}</a>
                    <a href="{{ route('register') }}" class="text-muted hover:text-ink">{{ __('landing.nav.cta') }}</a>
                </div>
                <p class="text-muted">{{ __('landing.footer.credit') }}</p>
            </div>
        </footer>
    </body>
</html>
