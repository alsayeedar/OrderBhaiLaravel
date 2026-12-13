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
    <body class="bg-paper text-ink antialiased min-h-screen flex flex-col justify-center px-4 py-8">
        <div class="w-full max-w-[400px] mx-auto">
            <div class="mb-3">
                <a href="{{ url('/') }}" class="inline-flex items-center" aria-label="{{ config('app.name', 'OrderBhai') }}">
                    <img
                        src="{{ asset('images/orderbhai.gif') }}"
                        alt="{{ config('app.name', 'OrderBhai') }}"
                        class="h-12 w-auto -ml-3 block"
                    >
                </a>
            </div>

            <main class="border border-line rounded-md bg-paper p-6">
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
