<x-auth.layout title="Sign in">
    <x-auth.card>
        <div class="mb-8">
            <h1 class="text-[1.75rem] font-semibold leading-tight tracking-[-0.03em] text-ink dark:text-[#f0f1ec]">Welcome back</h1>
            <p class="mt-2 text-sm leading-6 text-muted dark:text-[#a3a69d]">Sign in to continue to your training log.</p>
        </div>

        <x-auth.form-alert />

        <noscript>
            <p class="mb-5 rounded-lg border border-line bg-canvas px-3.5 py-3 text-sm leading-5 text-muted dark:border-[#2a312b] dark:bg-[#101411] dark:text-[#a3a69d]">
                JavaScript is required to sign in. Enable JavaScript and reload this page.
            </p>
        </noscript>

        <form method="post" action="{{ route('login') }}" data-auth-form data-auth-mode="login" data-auth-redirect="{{ route('home') }}" novalidate>
            <div class="space-y-5">
                <x-auth.input
                    name="email"
                    label="Email address"
                    type="email"
                    autocomplete="username"
                    inputmode="email"
                    placeholder="you@example.com"
                    required
                    autofocus
                />

                <x-auth.password-input
                    name="password"
                    label="Password"
                    autocomplete="current-password"
                    placeholder="Enter your password"
                    required
                >
                    <x-slot:aside>
                        <a
                            href="#"
                            data-forgot-password
                            aria-controls="forgot-password-note"
                            aria-expanded="false"
                            class="text-xs font-medium text-pine underline-offset-4 transition-colors hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 dark:text-[#9bc5b0] dark:focus-visible:ring-offset-[#171b18]"
                        >
                            Forgot password?
                        </a>
                    </x-slot:aside>
                </x-auth.password-input>
            </div>

            <p
                id="forgot-password-note"
                data-forgot-password-note
                class="mt-3 hidden rounded-lg bg-[#f1f3ef] px-3 py-2 text-xs leading-5 text-muted dark:bg-[#101411] dark:text-[#a3a69d]"
            >
                Password reset is not available yet. It is coming in a future update.
            </p>

            <label class="mt-5 flex w-fit items-center gap-2.5 text-sm text-[#3f423b] dark:text-[#c3c7bd]">
                <input
                    type="checkbox"
                    name="remember"
                    class="h-4 w-4 rounded border-field bg-white accent-pine focus:ring-2 focus:ring-pine/25 dark:border-[#606b61] dark:bg-[#101411]"
                >
                <span>Remember me</span>
            </label>

            <x-auth.submit-button label="Sign in" loading-label="Signing in…" class="mt-6" />
        </form>
    </x-auth.card>

    <p class="mt-6 text-center text-sm text-muted dark:text-[#a3a69d]">
        New to {{ config('app.name', 'Exersaize') }}?
        <a
            href="{{ route('register') }}"
            class="font-semibold text-pine underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 dark:text-[#9bc5b0] dark:focus-visible:ring-offset-[#0f1210]"
        >
            Create an account
        </a>
    </p>
</x-auth.layout>
