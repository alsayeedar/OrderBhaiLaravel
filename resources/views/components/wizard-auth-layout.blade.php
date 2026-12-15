@props([
    'title' => null,
    'headerActionHref' => route('register'),
    'headerActionLabel' => __('Create your shop'),
    'gridClass' => 'items-stretch md:grid-cols-2',
])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ filled($title) ? $title.' — '.config('app.name', 'OrderBhai') : config('app.name', 'OrderBhai') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600&family=Space+Grotesk:wght@400;500;600&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="ob-wizard">
        <div class="mx-auto flex min-h-screen max-w-[1100px] flex-col px-5 md:px-12">
            <header class="flex items-center justify-between gap-4 py-7">
                <a href="{{ route('landing') }}" class="flex items-center gap-2 text-lg font-semibold text-wizard shrink-0">
                    <svg width="22" height="22" viewBox="0 0 22 22" aria-hidden="true">
                        <path d="M11 0c1 6 5 10 11 11-6 1-10 5-11 11-1-6-5-10-11-11C6 10 10 6 11 0z" fill="#1b1b1b" />
                    </svg>{{ config('app.name', 'OrderBhai') }}
                </a>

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

                    <a href="{{ $headerActionHref }}" class="wz-btn-line">{{ $headerActionLabel }}</a>
                </div>
            </header>

            <main class="grid flex-1 gap-6 pb-12 pt-2 md:gap-8 {{ $gridClass }}">
                {{ $slot }}
            </main>

            <footer class="border-t border-wizard/15 py-6 font-mono text-[11px] text-wizard/70">
                {{ __('landing.footer.credit') }}
            </footer>
        </div>
    </body>
</html>
