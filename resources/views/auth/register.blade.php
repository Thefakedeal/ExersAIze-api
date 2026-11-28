<x-auth.layout title="Create account">
    <x-auth.card>
        <div class="mb-8">
            <h1 class="text-[1.75rem] font-semibold leading-tight tracking-[-0.03em] text-ink dark:text-[#f0f1ec]">Create your account</h1>
            <p class="mt-2 text-sm leading-6 text-muted dark:text-[#a3a69d]">Start tracking your training in a few seconds.</p>
        </div>

        <form method="post" action="{{ route('register.store') }}" novalidate>
            @csrf

            <div class="space-y-5">
                <x-auth.input
                    name="name"
                    label="Full name"
                    autocomplete="name"
                    placeholder="Jordan Lee"
                    value="{{ old('name') }}"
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
                    value="{{ old('email') }}"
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
