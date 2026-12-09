<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'OrderBhai') }}</title>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Noto+Sans+Bengali:wght@400;500;600&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-paper text-ink antialiased min-h-screen flex flex-col">
        <header class="h-16 border-b border-line bg-paper">
            <div class="max-w-[1120px] mx-auto h-full px-6 lg:px-8 flex items-center justify-between gap-4">
                <a href="{{ url('/') }}" class="text-xl font-semibold tracking-[-0.01em] text-ink">
                    {{ config('app.name', 'OrderBhai') }}
                </a>

                <nav class="flex items-center gap-4" aria-label="{{ __('Primary navigation') }}">
                    @auth
                        <x-button :href="route('dashboard')">{{ __('Dashboard') }}</x-button>
                    @else
                        <a href="{{ route('login') }}" class="btn-tertiary">{{ __('Log in') }}</a>
                        <x-button :href="route('register')">{{ __('Create your shop') }}</x-button>
                    @endauth
                </nav>
            </div>
        </header>

        <main class="flex-1">
            <section class="max-w-[1120px] mx-auto px-6 lg:px-8 py-16 lg:py-24">
                <div class="max-w-[680px]">
                    <h1 class="text-4xl sm:text-5xl font-semibold leading-[1.08] tracking-[-0.02em] text-ink">
                        {{ __('Know where every order is and what every courier owes you.') }}
                    </h1>
                    <p class="mt-6 text-lg leading-[1.6] text-ink">
                        {{ __('OrderBhai helps Facebook and Instagram sellers in Bangladesh record orders, send parcels to couriers, and track cash on delivery.') }}
                    </p>
                    <div class="mt-8 flex flex-col sm:flex-row sm:items-center gap-3">
                        <x-button :href="route('register')" :full-mobile="true">{{ __('Create your shop') }}</x-button>
                        <x-button variant="secondary" :href="route('login')">{{ __('Log in') }}</x-button>
                    </div>
                    <p class="mt-4 text-sm text-muted">
                        {{ __('Built for sellers who take orders on Facebook, Messenger, and Instagram.') }}
                    </p>
                </div>
            </section>
        </main>

        <footer class="border-t border-line py-8">
            <div class="max-w-[1120px] mx-auto px-6 lg:px-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 text-sm text-muted">
                <span class="font-semibold text-ink">{{ config('app.name', 'OrderBhai') }}</span>
                <span>{{ __('Order and cash-on-delivery manager for online sellers.') }}</span>
            </div>
        </footer>
    </body>
</html>
