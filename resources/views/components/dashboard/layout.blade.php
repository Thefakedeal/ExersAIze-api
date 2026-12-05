@props(['title'])

@php
    $user = auth()->user();

    $navigation = [
        ['label' => 'Overview', 'route' => 'dashboard', 'active' => request()->routeIs('dashboard')],
    ];

    if ($user->can('exercises.view')) {
        $navigation[] = ['label' => 'Exercises', 'route' => 'exercises.index', 'active' => request()->routeIs('exercises.*')];
    }

    $navigation[] = ['label' => 'My Exercises', 'route' => 'custom-exercises.index', 'active' => request()->routeIs('custom-exercises.*')];

    if ($user->can('routines.view')) {
        $navigation[] = ['label' => 'Routines', 'route' => 'routines.index', 'active' => request()->routeIs('routines.*')];
    }

    $navigation[] = ['label' => 'My Routines', 'route' => 'custom-routines.index', 'active' => request()->routeIs('custom-routines.*')];

    $navigation[] = ['label' => 'Home', 'route' => 'home', 'active' => false];
@endphp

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
        @livewireStyles
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full bg-canvas font-sans text-ink antialiased selection:bg-pine selection:text-white dark:bg-[#0f1210] dark:text-[#f0f1ec]">
        <div class="flex min-h-screen">
            <aside class="hidden w-64 shrink-0 flex-col bg-pine-deep px-5 py-6 text-[#f4f3ef] lg:flex dark:bg-[#0b0f0c]">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2.5" aria-label="{{ config('app.name', 'Exersaize') }} home">
                    <x-auth.logo class="h-8 w-8 text-pine-soft" />
                    <span class="text-base font-semibold tracking-[-0.02em]">{{ config('app.name', 'Exersaize') }}</span>
                </a>

                <nav class="mt-10 flex flex-col gap-1" aria-label="Dashboard">
                    @foreach ($navigation as $item)
                        <a
                            href="{{ route($item['route']) }}"
                            @if ($item['active']) aria-current="page" @endif
                            class="rounded-lg px-3 py-2 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60 {{ $item['active'] ? 'bg-white/10 text-white' : 'text-pine-muted hover:bg-white/5 hover:text-white' }}"
                        >
                            {{ $item['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="mt-auto border-t border-white/10 pt-5">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-white/10 text-xs font-semibold" aria-hidden="true">
                            {{ $user->initials() }}
                        </span>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">{{ $user->name }}</p>
                            <p class="truncate text-xs text-pine-dark">{{ $user->email }}</p>
                        </div>
                    </div>

                    <form method="post" action="{{ route('logout') }}" class="mt-4">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex h-9 w-full items-center justify-center rounded-lg border border-white/15 px-3 text-sm font-medium text-[#f4f3ef] transition-colors hover:bg-white/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white/60"
                        >
                            Log out
                        </button>
                    </form>
                </div>
            </aside>

            <div class="flex min-w-0 flex-1 flex-col">
                <header class="border-b border-line dark:border-[#2a312b]">
                    <div class="flex items-center justify-between gap-4 px-5 py-4 sm:px-8">
                        <div class="flex items-center gap-3">
                            <a href="{{ route('home') }}" class="inline-flex items-center lg:hidden" aria-label="{{ config('app.name', 'Exersaize') }} home">
                                <x-auth.logo class="h-7 w-7 text-pine dark:text-[#9bc5b0]" />
                            </a>
                            <p class="hidden text-sm font-medium text-muted lg:block dark:text-[#a3a69d]">{{ $title }}</p>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-pine text-xs font-semibold text-white lg:hidden dark:bg-[#e6e9e1] dark:text-[#121512]" aria-hidden="true">
                                {{ $user->initials() }}
                            </span>
                            <span class="hidden text-sm font-medium sm:inline">{{ $user->name }}</span>

                            <form method="post" action="{{ route('logout') }}" class="lg:hidden">
                                @csrf
                                <button
                                    type="submit"
                                    class="inline-flex h-9 items-center justify-center rounded-lg border border-line bg-white px-3.5 text-sm font-medium text-ink transition-colors hover:bg-[#ecebe4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:border-[#2a312b] dark:bg-[#171b18] dark:text-[#f0f1ec] dark:hover:bg-[#1f251f] dark:focus-visible:ring-offset-[#0f1210]"
                                >
                                    Log out
                                </button>
                            </form>
                        </div>
                    </div>

                    <nav class="flex flex-wrap gap-1 border-t border-line px-5 py-2 lg:hidden dark:border-[#2a312b]" aria-label="Dashboard">
                        @foreach ($navigation as $item)
                            <a
                                href="{{ route($item['route']) }}"
                                @if ($item['active']) aria-current="page" @endif
                                class="rounded-lg px-3 py-1.5 text-sm font-medium transition-colors {{ $item['active'] ? 'bg-pine/10 text-pine dark:bg-white/10 dark:text-[#e6e9e1]' : 'text-muted hover:text-ink dark:text-[#a3a69d] dark:hover:text-[#f0f1ec]' }}"
                            >
                                {{ $item['label'] }}
                            </a>
                        @endforeach
                    </nav>
                </header>

                <main class="flex-1 px-5 py-8 sm:px-8 sm:py-10">
                    {{ $slot }}
                </main>
            </div>
        </div>

        @livewireScripts
    </body>
</html>
