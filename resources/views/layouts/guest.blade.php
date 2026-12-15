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
    <body class="ob-wizard min-h-screen flex flex-col justify-between px-5 md:px-12">
        <div class="mx-auto flex w-full max-w-[1100px] flex-1 flex-col">
            <header class="flex items-center justify-between gap-4 py-7">
                <a href="{{ route('landing') }}" class="flex items-center gap-2 text-lg font-semibold text-wizard shrink-0">
                    <svg width="22" height="22" viewBox="0 0 22 22" aria-hidden="true">
                        <path d="M11 0c1 6 5 10 11 11-6 1-10 5-11 11-1-6-5-10-11-11C6 10 10 6 11 0z" fill="#1b1b1b" />
                    </svg>{{ config('app.name', 'OrderBhai') }}
                </a>
                <a href="{{ route('login') }}" class="wz-btn-line">{{ __('Log in') }}</a>
            </header>

            <main class="my-auto mx-auto w-full max-w-[440px] py-8">
                <div class="rounded-[22px] border-[1.5px] border-b-[6px] border-wizard bg-white p-6 md:p-8">
                    {{ $slot }}
                </div>
            </main>

            <footer class="border-t border-wizard/15 py-6 font-mono text-[11px] text-wizard/70">
                {{ __('landing.footer.credit') }}
            </footer>
        </div>
    </body>
</html>
