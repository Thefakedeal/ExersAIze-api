<x-app.layout title="Welcome">
    <x-slot:actions>
        <a
            href="{{ route('login') }}"
            class="inline-flex h-9 items-center justify-center rounded-lg px-3 text-sm font-medium text-muted transition-colors hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:text-[#a3a69d] dark:hover:text-[#f0f1ec] dark:focus-visible:ring-offset-[#0f1210]"
        >
            Log in
        </a>
        <a
            href="{{ route('register') }}"
            class="inline-flex h-9 items-center justify-center rounded-lg bg-pine px-4 text-sm font-semibold text-white transition-colors hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:bg-[#e6e9e1] dark:text-[#121512] dark:hover:bg-white dark:focus-visible:ring-[#8fb7a3] dark:focus-visible:ring-offset-[#0f1210]"
        >
            Register
        </a>
    </x-slot:actions>

    <div class="flex flex-1 flex-col justify-center">
        <div class="max-w-2xl">
            <h1 class="text-[2.5rem] font-semibold leading-[1.04] tracking-[-0.04em] sm:text-6xl">
                Every session, accounted for.
            </h1>
            <p class="mt-6 max-w-md text-base leading-7 text-muted dark:text-[#a3a69d]">
                Exersaize is a training log for people who show up. Record the work, follow the progress, and keep the streak honest.
            </p>

            <div class="mt-9 flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('login') }}"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-pine px-5 text-sm font-semibold text-white transition-colors hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:bg-[#e6e9e1] dark:text-[#121512] dark:hover:bg-white dark:focus-visible:ring-[#8fb7a3] dark:focus-visible:ring-offset-[#0f1210]"
                >
                    Log in
                </a>
                <a
                    href="{{ route('register') }}"
                    class="inline-flex h-11 items-center justify-center rounded-lg border border-line bg-white px-5 text-sm font-semibold text-ink transition-colors hover:bg-[#ecebe4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:border-[#2a312b] dark:bg-[#171b18] dark:text-[#f0f1ec] dark:hover:bg-[#1f251f] dark:focus-visible:ring-offset-[#0f1210]"
                >
                    Create an account
                </a>
            </div>
        </div>

        <dl class="mt-16 grid gap-px overflow-hidden rounded-xl border border-line bg-line sm:grid-cols-3 dark:border-[#2a312b] dark:bg-[#2a312b]">
            <div class="bg-canvas px-5 py-4 dark:bg-[#0f1210]">
                <dt class="text-sm font-medium">Session history</dt>
                <dd class="mt-1 text-sm leading-6 text-muted dark:text-[#a3a69d]">Every set you log, kept in one place.</dd>
            </div>
            <div class="bg-canvas px-5 py-4 dark:bg-[#0f1210]">
                <dt class="text-sm font-medium">Progress over time</dt>
                <dd class="mt-1 text-sm leading-6 text-muted dark:text-[#a3a69d]">See what is actually changing.</dd>
            </div>
            <div class="bg-canvas px-5 py-4 dark:bg-[#0f1210]">
                <dt class="text-sm font-medium">One account</dt>
                <dd class="mt-1 text-sm leading-6 text-muted dark:text-[#a3a69d]">The same log on web and mobile.</dd>
            </div>
        </dl>
    </div>
</x-app.layout>
