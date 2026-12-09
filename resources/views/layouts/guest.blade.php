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
        <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Noto+Sans+Bengali:wght@400;500;600&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-paper text-ink antialiased min-h-screen">
        <div class="min-h-screen grid grid-cols-1 lg:grid-cols-12">
            <!-- Left architectural ledger column (desktop) -->
            <aside class="hidden lg:flex lg:col-span-5 bg-ink text-paper p-10 xl:p-12 flex-col justify-between">
                <div class="flex items-center justify-between">
                    <a href="{{ url('/') }}" class="text-2xl font-semibold tracking-[-0.01em] text-paper">
                        {{ config('app.name', 'OrderBhai') }}
                    </a>
                    <a href="{{ url('/') }}" class="text-sm text-paper underline underline-offset-[3px]">
                        {{ __('Back to home') }}
                    </a>
                </div>

                <div class="space-y-8 my-auto py-12">
                    <div class="space-y-3">
                        <h2 class="text-3xl font-semibold leading-[1.18] tracking-[-0.015em] text-paper">
                            {{ __('Every order, parcel, and COD taka in one ledger.') }}
                        </h2>
                        <p class="text-sm leading-relaxed text-line">
                            {{ __('Built for Bangladeshi Facebook and Instagram sellers who want clean stock tracking, return alerts, and exact courier reconciliation.') }}
                        </p>
                    </div>

                    <div class="border border-line-strong p-5 space-y-4">
                        <div class="flex items-center justify-between border-b border-line-strong pb-3">
                            <div>
                                <p class="text-sm font-semibold text-paper">OB-000124</p>
                                <p class="text-xs text-line">{{ __('Rahima Akter · Mirpur 10, Dhaka') }}</p>
                            </div>
                            <span class="px-2 py-1 border border-paper text-xs font-medium text-paper rounded">
                                {{ __('Delivered') }}
                            </span>
                        </div>

                        <dl class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <dt class="text-line">{{ __('Order total') }}</dt>
                                <dd class="tabular-nums font-medium">৳ 2,500</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-line">{{ __('Courier fee') }}</dt>
                                <dd class="tabular-nums">৳ 120</dd>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-line-strong font-semibold">
                                <dt>{{ __('Net COD due') }}</dt>
                                <dd class="tabular-nums">৳ 2,380</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <ul class="space-y-2 border-t border-line-strong pt-6 text-xs text-line">
                    <li>{{ __('1. Private workspace per shop with role-based staff permissions.') }}</li>
                    <li>{{ __('2. Automatic stock deduction on confirmation and return alerts.') }}</li>
                    <li>{{ __('3. Courier dispatch tracking and fee-aware COD reconciliation.') }}</li>
                </ul>
            </aside>

            <!-- Right auth column -->
            <div class="lg:col-span-7 flex flex-col justify-between px-4 py-8 sm:px-8 lg:px-12">
                <!-- Mobile brand header -->
                <div class="lg:hidden w-full max-w-[440px] mx-auto mb-6 flex items-center justify-between">
                    <a href="{{ url('/') }}" class="text-2xl font-semibold tracking-[-0.01em] text-ink">
                        {{ config('app.name', 'OrderBhai') }}
                    </a>
                    <a href="{{ url('/') }}" class="btn-tertiary">
                        {{ __('Home') }}
                    </a>
                </div>

                <main class="w-full max-w-[440px] mx-auto my-auto border border-line bg-paper p-6 sm:p-8">
                    {{ $slot }}
                </main>

                <footer class="w-full max-w-[440px] mx-auto mt-8 flex items-center justify-between text-xs text-muted">
                    <span>{{ config('app.name', 'OrderBhai') }}</span>
                    <div class="flex items-center gap-4">
                        <a href="{{ route('login') }}" class="hover:text-ink underline underline-offset-[3px]">{{ __('Log in') }}</a>
                        <a href="{{ route('register') }}" class="hover:text-ink underline underline-offset-[3px]">{{ __('Create your shop') }}</a>
                    </div>
                </footer>
            </div>
        </div>
    </body>
</html>
