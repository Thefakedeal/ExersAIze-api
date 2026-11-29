@props(['title'])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light dark">

        <title>{{ $title }} - {{ config('app.name', 'Exersaize') }}</title>

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-full flex-col bg-canvas font-sans text-ink antialiased selection:bg-pine selection:text-white dark:bg-[#0f1210] dark:text-[#f0f1ec]">
        <header class="border-b border-line dark:border-[#2a312b]">
            <div class="mx-auto flex w-full max-w-5xl items-center justify-between gap-4 px-5 py-4 sm:px-8">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5" aria-label="{{ config('app.name', 'Exersaize') }} home">
                    <x-auth.logo class="h-8 w-8 text-pine dark:text-[#9bc5b0]" />
                    <span class="text-base font-semibold tracking-[-0.02em]">{{ config('app.name', 'Exersaize') }}</span>
                </a>

                <nav class="flex items-center gap-2" aria-label="Account">
                    {{ $actions ?? '' }}
                </nav>
            </div>
        </header>

        <main class="mx-auto flex w-full max-w-5xl flex-1 flex-col px-5 py-12 sm:px-8 sm:py-16">
            {{ $slot }}
        </main>

        <footer class="border-t border-line dark:border-[#2a312b]">
            <div class="mx-auto flex w-full max-w-5xl items-center justify-between px-5 py-5 text-xs text-faint sm:px-8 dark:text-[#a3a69d]">
                <p>&copy; {{ date('Y') }} {{ config('app.name', 'Exersaize') }}</p>
                <p>Web &amp; mobile</p>
            </div>
        </footer>
    </body>
</html>
