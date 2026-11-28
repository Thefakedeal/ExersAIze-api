@props(['title'])

<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    data-auth-api-base="{{ url('/api') }}"
    data-home-url="{{ route('home') }}"
    class="h-full"
>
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
    <body class="min-h-full bg-canvas font-sans text-ink antialiased selection:bg-pine selection:text-white dark:bg-[#0f1210] dark:text-[#f0f1ec]">
        <div class="min-h-screen lg:grid lg:grid-cols-[minmax(0,0.88fr)_minmax(0,1.12fr)]">
            <aside class="relative hidden min-h-screen flex-col justify-between overflow-hidden bg-pine-deep px-10 py-12 text-[#f4f3ef] lg:flex xl:px-14 xl:py-14 dark:bg-[#0b0f0c]">
                <a href="{{ route('home') }}" class="inline-flex w-fit items-center gap-3" aria-label="{{ config('app.name', 'Exersaize') }} home">
                    <x-auth.logo class="h-10 w-10 text-pine-soft" />
                    <span class="text-lg font-semibold tracking-[-0.02em]">{{ config('app.name', 'Exersaize') }}</span>
                </a>

                <div class="max-w-[21rem] py-16">
                    <p class="text-sm font-medium text-pine-soft">Your training log</p>
                    <p class="mt-4 text-[2.75rem] font-semibold leading-[1.04] tracking-[-0.035em] text-[#f7f6f1]">
                        Move with intent.
                    </p>
                    <p class="mt-6 text-[15px] leading-7 text-pine-muted">
                        Sign in to record each session, follow your progress, and keep the work consistent.
                    </p>
                </div>

                <div class="flex items-end justify-between gap-8 border-t border-white/10 pt-6 text-xs text-pine-dark">
                    <p>&copy; {{ date('Y') }} {{ config('app.name', 'Exersaize') }}</p>
                    <p>Web &amp; mobile</p>
                </div>
            </aside>

            <main class="flex min-h-screen flex-col bg-canvas dark:bg-[#0f1210]">
                <header class="flex items-center justify-between border-b border-line px-5 py-5 sm:px-8 lg:hidden dark:border-[#2a312b]">
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5" aria-label="{{ config('app.name', 'Exersaize') }} home">
                        <x-auth.logo class="h-8 w-8 text-pine dark:text-[#9bc5b0]" />
                        <span class="text-base font-semibold tracking-[-0.02em]">{{ config('app.name', 'Exersaize') }}</span>
                    </a>

                    <a href="{{ route('home') }}" class="text-sm font-medium text-muted underline-offset-4 hover:text-ink hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 dark:text-[#a3a69d] dark:hover:text-[#f0f1ec] dark:focus-visible:ring-offset-[#0f1210]">
                        Home
                    </a>
                </header>

                <div class="flex flex-1 items-center justify-center px-5 py-10 sm:px-8 sm:py-14 lg:px-12">
                    <div class="w-full max-w-[420px]">
                        {{ $slot }}
                    </div>
                </div>
            </main>
        </div>
    </body>
</html>
