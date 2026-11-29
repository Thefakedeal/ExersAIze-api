<x-dashboard.layout title="Dashboard">
    <div class="mx-auto w-full max-w-5xl">
        <h1 class="text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">Dashboard</h1>
        <p class="mt-2 max-w-lg text-sm leading-6 text-muted dark:text-[#a3a69d]">
            Welcome, {{ auth()->user()->name }}. This is the starting point for the tools below.
        </p>

        <div class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <section class="rounded-xl border border-line bg-white p-6 dark:border-[#2a312b] dark:bg-[#171b18]">
                <h2 class="text-sm font-semibold">Training log</h2>
                <p class="mt-1.5 text-sm leading-6 text-muted dark:text-[#a3a69d]">Your recorded sessions will appear here.</p>
                <div class="mt-5 space-y-2" aria-hidden="true">
                    <div class="h-3 w-3/4 rounded bg-[#ecebe4] dark:bg-[#232a24]"></div>
                    <div class="h-3 w-1/2 rounded bg-[#ecebe4] dark:bg-[#232a24]"></div>
                    <div class="h-3 w-2/3 rounded bg-[#ecebe4] dark:bg-[#232a24]"></div>
                </div>
            </section>

            <section class="rounded-xl border border-line bg-white p-6 dark:border-[#2a312b] dark:bg-[#171b18]">
                <h2 class="text-sm font-semibold">Progress</h2>
                <p class="mt-1.5 text-sm leading-6 text-muted dark:text-[#a3a69d]">Trends across your sessions will land here.</p>
                <div class="mt-5 space-y-2" aria-hidden="true">
                    <div class="h-3 w-2/3 rounded bg-[#ecebe4] dark:bg-[#232a24]"></div>
                    <div class="h-3 w-3/4 rounded bg-[#ecebe4] dark:bg-[#232a24]"></div>
                    <div class="h-3 w-1/3 rounded bg-[#ecebe4] dark:bg-[#232a24]"></div>
                </div>
            </section>

            <section class="rounded-xl border border-line bg-white p-6 dark:border-[#2a312b] dark:bg-[#171b18]">
                <h2 class="text-sm font-semibold">Goals</h2>
                <p class="mt-1.5 text-sm leading-6 text-muted dark:text-[#a3a69d]">Targets and reminders will be managed here.</p>
                <div class="mt-5 space-y-2" aria-hidden="true">
                    <div class="h-3 w-1/2 rounded bg-[#ecebe4] dark:bg-[#232a24]"></div>
                    <div class="h-3 w-2/3 rounded bg-[#ecebe4] dark:bg-[#232a24]"></div>
                    <div class="h-3 w-3/4 rounded bg-[#ecebe4] dark:bg-[#232a24]"></div>
                </div>
            </section>
        </div>
    </div>
</x-dashboard.layout>
