<x-auth.layout title="Create account">
    <x-auth.card>
        <div class="mb-8">
            <h1 class="text-[1.75rem] font-semibold leading-tight tracking-[-0.03em] text-ink dark:text-[#f0f1ec]">Create your account</h1>
            <p class="mt-2 text-sm leading-6 text-muted dark:text-[#a3a69d]">Start tracking your training in a few seconds.</p>
        </div>

        <x-auth.form-alert />

        <noscript>
            <p class="mb-5 rounded-lg border border-line bg-canvas px-3.5 py-3 text-sm leading-5 text-muted dark:border-[#2a312b] dark:bg-[#101411] dark:text-[#a3a69d]">
                JavaScript is required to create an account. Enable JavaScript and reload this page.
            </p>
        </noscript>

        <form method="post" action="{{ route('register') }}" data-auth-form data-auth-mode="register" data-auth-redirect="{{ route('home') }}" novalidate>
            <div class="space-y-5">
                <x-auth.input
                    name="name"
                    label="Full name"
                    autocomplete="name"
                    placeholder="Jordan Lee"
                    required
                    autofocus
                />

                <x-auth.input
                    name="email"
                    label="Email address"
                    type="email"
                    autocomplete="email"
                    inputmode="email"
                    placeholder="you@example.com"
                    required
                />

                <x-auth.password-input
                    name="password"
                    label="Password"
                    autocomplete="new-password"
                    placeholder="Create a password"
                    hint="Use at least 8 characters."
                    required
                />

                <x-auth.password-input
                    name="password_confirmation"
                    label="Confirm password"
                    autocomplete="new-password"
                    placeholder="Repeat your password"
                    required
                />
            </div>

            <x-auth.submit-button label="Create account" loading-label="Creating account…" class="mt-6" />
        </form>
    </x-auth.card>

    <p class="mt-6 text-center text-sm text-muted dark:text-[#a3a69d]">
        Already have an account?
        <a
            href="{{ route('login') }}"
            class="font-semibold text-pine underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 dark:text-[#9bc5b0] dark:focus-visible:ring-offset-[#0f1210]"
        >
            Sign in
        </a>
    </p>
</x-auth.layout>
