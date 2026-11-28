@props([
    'label',
    'loadingLabel' => 'Please wait…',
])

<button
    type="submit"
    data-submit-button
    data-loading-text="{{ $loadingLabel }}"
    {{ $attributes->merge(['class' => 'inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-pine px-4 text-sm font-semibold text-white shadow-[0_1px_2px_rgba(23,25,21,0.12)] transition-colors hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 focus-visible:ring-offset-white disabled:cursor-not-allowed disabled:opacity-60 dark:bg-[#e6e9e1] dark:text-[#121512] dark:hover:bg-white dark:focus-visible:ring-[#8fb7a3] dark:focus-visible:ring-offset-[#171b18]']) }}
>
    <svg data-spinner class="hidden h-4 w-4 animate-spin motion-reduce:animate-none" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <circle class="opacity-25" cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" />
        <path class="opacity-75" d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
    </svg>

    <span data-submit-label>{{ $label }}</span>
</button>
