<x-app.layout title="Home">
    <x-slot:actions>
        <span class="inline-flex items-center gap-2.5">
            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-pine text-xs font-semibold text-white dark:bg-[#e6e9e1] dark:text-[#121512]" aria-hidden="true">
                {{ auth()->user()->initials() }}
            </span>
            <span class="hidden text-sm font-medium sm:inline">{{ auth()->user()->name }}</span>
        </span>

        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="inline-flex h-9 items-center justify-center rounded-lg border border-line bg-white px-3.5 text-sm font-medium text-ink transition-colors hover:bg-[#ecebe4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:border-[#2a312b] dark:bg-[#171b18] dark:text-[#f0f1ec] dark:hover:bg-[#1f251f] dark:focus-visible:ring-offset-[#0f1210]"
            >
                Log out
            </button>
        </form>
    </x-slot:actions>

    <div class="flex flex-1 flex-col justify-center">
        @if (session('warning'))
            <p class="mb-8 max-w-xl rounded-lg border border-line bg-white px-4 py-3 text-sm text-muted dark:border-[#2a312b] dark:bg-[#171b18] dark:text-[#a3a69d]" role="status">
                {{ session('warning') }}
            </p>
        @endif

        <h1 class="max-w-xl text-4xl font-semibold leading-[1.08] tracking-[-0.035em] sm:text-5xl">
            Welcome back, {{ auth()->user()->name }}.
        </h1>
        <p class="mt-5 max-w-md text-base leading-7 text-muted dark:text-[#a3a69d]">
            You are signed in. Your training history and progress will live here as the app grows.
        </p>
    </div>
</x-app.layout>
