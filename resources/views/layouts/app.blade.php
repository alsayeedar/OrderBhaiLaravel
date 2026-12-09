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
    <body class="bg-paper text-ink antialiased min-h-screen" x-data="{ mobileMenuOpen: false }">
        @include('layouts.navigation')

        <div class="lg:pl-60 min-h-screen">
            <main class="max-w-[1200px] p-4 lg:p-8">
                @php
                    $appUser = auth()->user();
                    $appTenant = $appUser?->tenant;
                    $appLimiter = app(\App\Services\PlanLimiter::class);
                @endphp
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
                                'plan' => $appTenant->currentPlan()?->name ?? 'Current',
                            ]) }}
                            @if ($appUser->isOwner())
                                <a href="{{ route('billing.index') }}" class="underline underline-offset-[3px] font-medium ml-1">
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
            class="fixed bottom-4 left-4 right-4 sm:right-auto sm:max-w-sm z-50 bg-ink text-paper px-4 py-3 rounded text-sm font-medium"
        >
            <span x-text="message"></span>
        </div>
    </body>
</html>
