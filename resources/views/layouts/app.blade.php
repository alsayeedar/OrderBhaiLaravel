<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ filled($title ?? null) ? $title.' — '.config('app.name', 'OrderBhai') : config('app.name', 'OrderBhai') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600&family=Space+Grotesk:wght@400;500;600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="ob-wizard min-h-screen" x-data="{ mobileMenuOpen: false }">
        <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:rounded-[10px] focus:bg-wizard focus:px-4 focus:py-2 focus:text-white">
            {{ __('Skip to content') }}
        </a>

        <div class="lg:grid lg:grid-cols-[260px_1fr] min-h-screen">
            @include('layouts.navigation')

            <div class="min-w-0 flex flex-col">
                @php
                    $appUser = auth()->user();
                    $appTenant = $appUser?->tenant;
                    $appPlan = $appTenant?->currentPlan();
                    $appLimiter = app(\App\Services\PlanLimiter::class);
                    $todayBangla = now('Asia/Dhaka')->format('l, j F Y');
                    $topbarTitle = filled($title ?? null)
                        ? $title
                        : ($appUser?->is_super_admin ? __('Platform Admin') : ($appTenant?->shop_name ?? config('app.name', 'OrderBhai')));
                    $topbarSubtitle = filled($subtitle ?? null)
                        ? $subtitle
                        : ($appUser?->is_super_admin
                            ? __('Platform administration').' · '.$todayBangla
                            : ($appTenant ? $appTenant->shop_name.' · '.$todayBangla : null));
                @endphp

                <!-- Desktop sticky workspace bar -->
                <header class="hidden lg:flex sticky top-0 z-20 h-[76px] items-center justify-between gap-4 border-b border-wizard/15 bg-white px-8 shrink-0">
                    <div class="min-w-0">
                        <h1 class="text-xl font-medium leading-tight text-wizard truncate">
                            {{ $topbarTitle }}
                        </h1>
                        @if ($topbarSubtitle)
                            <p class="app-lbl truncate mt-0.5">{{ $topbarSubtitle }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        @if (request()->routeIs('dashboard', 'admin.dashboard'))
                            @if ($appUser && ! $appUser->is_super_admin && $appUser->hasRole('owner', 'manager', 'staff', 'packer'))
                                <form method="GET" action="{{ route('orders.index') }}" class="hidden xl:block">
                                    <label class="relative block">
                                        <span class="sr-only">{{ __('Search orders') }}</span>
                                        <input
                                            type="search"
                                            name="search"
                                            placeholder="{{ __('Search order, name or phone') }}"
                                            class="w-60 rounded-[10px] border-[1.5px] border-wizard bg-white px-4 py-2 font-mono text-xs text-wizard placeholder:text-wizard/45 focus:bg-lime/15 focus:ring-0 focus:outline-none"
                                        >
                                    </label>
                                </form>
                            @elseif ($appUser?->is_super_admin)
                                <form method="GET" action="{{ route('admin.tenants.index') }}" class="hidden xl:block">
                                    <label class="relative block">
                                        <span class="sr-only">{{ __('Search shops') }}</span>
                                        <input
                                            type="search"
                                            name="search"
                                            placeholder="{{ __('Search shop name or slug') }}"
                                            class="w-60 rounded-[10px] border-[1.5px] border-wizard bg-white px-4 py-2 font-mono text-xs text-wizard placeholder:text-wizard/45 focus:bg-lime/15 focus:ring-0 focus:outline-none"
                                        >
                                    </label>
                                </form>
                            @endif
                        @endif

                        <button
                            type="button"
                            x-data="{ hasTour: false }"
                            @tour:ready.window="hasTour = Boolean($event.detail?.available)"
                            x-show="hasTour"
                            x-cloak
                            @click="$dispatch('start-product-tour')"
                            class="btn-secondary min-h-[38px] px-3.5 py-1.5 text-xs"
                        >
                            {{ __('tour.button') }}
                        </button>

                        <form method="POST" action="{{ route('locale.update') }}" class="flex items-center gap-1.5 font-mono text-xs sm:text-sm">
                            @csrf
                            <button
                                type="submit"
                                name="locale"
                                value="en"
                                class="px-1.5 py-1 cursor-pointer {{ app()->getLocale() === 'en' ? 'border-b-2 border-wizard font-bold text-wizard' : 'text-wizard/50 hover:text-wizard' }}"
                            >
                                EN
                            </button>
                            <button
                                type="submit"
                                name="locale"
                                value="bn"
                                class="px-1.5 py-1 cursor-pointer {{ app()->getLocale() === 'bn' ? 'border-b-2 border-wizard font-bold text-wizard' : 'text-wizard/50 hover:text-wizard' }}"
                            >
                                BN
                            </button>
                        </form>

                        @isset($actions)
                            <div class="flex items-center gap-2.5 whitespace-nowrap">
                                {{ $actions }}
                            </div>
                        @endisset
                    </div>
                </header>

                <main id="main-content" class="w-full flex-1 px-5 py-6 lg:px-8 lg:py-7">
                    <!-- Mobile page header -->
                    <div class="lg:hidden mb-6 pb-4 border-b border-wizard/15 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h1 class="text-2xl leading-tight font-medium tracking-[-0.02em] text-wizard">
                                {{ $topbarTitle }}
                            </h1>
                            @if (filled($subtitle ?? null))
                                <p class="mt-1 font-mono text-xs text-wizard/65">{{ $subtitle }}</p>
                            @endif
                        </div>
                        @isset($actions)
                            <div class="flex flex-wrap items-center gap-2.5">
                                {{ $actions }}
                            </div>
                        @endisset
                    </div>

                    @if (config('orderbhai.demo_mode'))
                        <div class="mb-6">
                            <x-notice>
                                {{ __('You are using the demo shop. Changes are reset every night.') }}
                            </x-notice>
                        </div>
                    @endif

                    @if ($appUser && ! $appUser->is_super_admin && $appTenant && $appLimiter->isNearOrderLimit($appTenant))
                        <div class="mb-6">
                            <x-notice>
                                {{ __('You have used :used of :limit monthly orders on your :plan plan.', [
                                    'used' => $appLimiter->ordersUsedThisMonth($appTenant),
                                    'limit' => $appLimiter->orderLimit($appTenant),
                                    'plan' => $appPlan?->name ?? 'Current',
                                ]) }}
                                @if ($appUser->isOwner())
                                    <a href="{{ route('billing.index') }}" class="underline underline-offset-4 font-medium ml-1">
                                        {{ __('View plans') }}
                                    </a>
                                @endif
                            </x-notice>
                        </div>
                    @endif

                    @isset($header)
                        <div class="mb-6">
                            {{ $header }}
                        </div>
                    @endisset

                    {{ $slot }}
                </main>
            </div>
        </div>

        <!-- Toast notification -->
        <div
            x-data="{
                show: @js(session()->has('toast')),
                message: @js(session('toast', '')),
                timer: null,
                open(msg) {
                    this.message = msg;
                    this.show = true;
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => { this.show = false; }, 4000);
                }
            }"
            x-init="if (show) { timer = setTimeout(() => { show = false; }, 4000); }"
            x-on:toast.window="open($event.detail)"
            x-show="show"
            x-cloak
            role="status"
            aria-live="polite"
            class="fixed bottom-4 left-4 right-4 sm:right-auto sm:max-w-sm z-50 bg-wizard text-white border-[1.5px] border-lime px-4 py-3 rounded-[14px] text-sm font-medium"
        >
            <span x-text="message"></span>
        </div>
    </body>
</html>
