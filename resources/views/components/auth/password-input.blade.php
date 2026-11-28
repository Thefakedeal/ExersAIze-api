@props([
    'name',
    'label',
    'autocomplete' => 'current-password',
    'placeholder' => null,
    'hint' => null,
    'autofocus' => false,
    'required' => false,
])

@php
    $errorId = $name.'-error';
    $hintId = $name.'-hint';
    $describedBy = trim(($hint ? $hintId.' ' : '').$errorId);
    $hasError = $errors->has($name);
@endphp

<div>
    <div class="flex items-center justify-between gap-4">
        <label for="{{ $name }}" class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">{{ $label }}</label>

        @isset($aside)
            {{ $aside }}
        @endisset
    </div>

    <div class="relative mt-2">
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="password"
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            @if ($autofocus) autofocus @endif
            @if ($required) required aria-required="true" @endif
            @if ($hasError) aria-invalid="true" @endif
            aria-describedby="{{ $describedBy }}"
            {{ $attributes->merge(['class' => 'block h-11 w-full rounded-lg border border-field bg-white pr-11 pl-3.5 text-[15px] text-ink shadow-[0_1px_1px_rgba(23,25,21,0.03)] outline-none transition-colors placeholder:text-faint focus:border-pine focus:ring-2 focus:ring-pine/15 aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/15 dark:border-[#606b61] dark:bg-[#101411] dark:text-[#f0f1ec] dark:placeholder:text-[#7f867c] dark:focus:border-[#8fb7a3] dark:focus:ring-[#8fb7a3]/15 dark:aria-[invalid=true]:border-red-400 dark:aria-[invalid=true]:focus:border-red-400 dark:aria-[invalid=true]:focus:ring-red-400/15']) }}
        >

        <button
            type="button"
            data-password-toggle
            data-target="{{ $name }}"
            aria-controls="{{ $name }}"
            aria-label="Show password"
            aria-pressed="false"
            class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-lg text-[#6b6e66] transition-colors hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-pine/60 dark:text-[#9ca398] dark:hover:text-[#f0f1ec] dark:focus-visible:ring-[#8fb7a3]/60"
        >
            <svg data-eye-icon class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <path d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12Z" stroke-linecap="round" stroke-linejoin="round" />
                <circle cx="12" cy="12" r="2.75" />
            </svg>

            <svg data-eye-off-icon class="hidden h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <path d="m3 3 18 18" stroke-linecap="round" />
                <path d="M10.6 6.3c.46-.08.93-.12 1.4-.12 6 0 9.75 6.75 9.75 6.75a17.7 17.7 0 0 1-3.07 3.81M6.2 6.7C3.75 8.35 2.25 12 2.25 12s3.75 6.75 9.75 6.75c1.3 0 2.5-.32 3.58-.82" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M9.88 9.88a3 3 0 0 0 4.24 4.24" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
        </button>
    </div>

    @if ($hint)
        <p id="{{ $hintId }}" class="mt-1.5 text-xs leading-5 text-muted dark:text-[#9ca398]">{{ $hint }}</p>
    @endif

    <p id="{{ $errorId }}" class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300 {{ $hasError ? '' : 'hidden' }}">
        {{ $errors->first($name) }}
    </p>
</div>
