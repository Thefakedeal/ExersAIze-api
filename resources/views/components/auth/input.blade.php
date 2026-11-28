@props([
    'name',
    'label',
    'type' => 'text',
    'autocomplete' => null,
    'placeholder' => null,
    'hint' => null,
    'inputmode' => null,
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
    <label for="{{ $name }}" class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">{{ $label }}</label>

    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($inputmode) inputmode="{{ $inputmode }}" @endif
        @if ($autofocus) autofocus @endif
        @if ($required) required aria-required="true" @endif
        @if ($hasError) aria-invalid="true" @endif
        aria-describedby="{{ $describedBy }}"
        {{ $attributes->merge(['class' => 'mt-2 block h-11 w-full rounded-lg border border-field bg-white px-3.5 text-[15px] text-ink shadow-[0_1px_1px_rgba(23,25,21,0.03)] outline-none transition-colors placeholder:text-faint focus:border-pine focus:ring-2 focus:ring-pine/15 aria-[invalid=true]:border-red-600 aria-[invalid=true]:focus:border-red-600 aria-[invalid=true]:focus:ring-red-600/15 dark:border-[#606b61] dark:bg-[#101411] dark:text-[#f0f1ec] dark:placeholder:text-[#7f867c] dark:focus:border-[#8fb7a3] dark:focus:ring-[#8fb7a3]/15 dark:aria-[invalid=true]:border-red-400 dark:aria-[invalid=true]:focus:border-red-400 dark:aria-[invalid=true]:focus:ring-red-400/15']) }}
    >

    @if ($hint)
        <p id="{{ $hintId }}" class="mt-1.5 text-xs leading-5 text-muted dark:text-[#9ca398]">{{ $hint }}</p>
    @endif

    <p id="{{ $errorId }}" class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300 {{ $hasError ? '' : 'hidden' }}">
        {{ $errors->first($name) }}
    </p>
</div>
