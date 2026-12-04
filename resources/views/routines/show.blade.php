<x-dashboard.layout title="{{ $routine->name }}">
    <div class="max-w-2xl">
        <div class="flex items-center gap-2 text-sm text-muted dark:text-[#a3a69d]">
            <a href="{{ route('routines.index') }}" class="hover:text-ink hover:underline dark:hover:text-[#f0f1ec]">Routines</a>
            <span aria-hidden="true">/</span>
            <span class="text-ink dark:text-[#f0f1ec]">{{ $routine->name }}</span>
        </div>

        <h1 class="mt-4 text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">{{ $routine->name }}</h1>

        <div class="mt-6 space-y-6 rounded-xl border border-line bg-white p-6 dark:border-[#2a312b] dark:bg-[#171b18]">
            <div>
                <dt class="text-xs font-semibold uppercase text-muted dark:text-[#a3a69d]">Description</dt>
                <dd class="mt-1.5 text-sm leading-6">{{ $routine->description ?: 'No description provided.' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase text-muted dark:text-[#a3a69d]">Exercises</dt>
                <dd class="mt-2">
                    @if ($routine->exercises->isEmpty())
                        <p class="text-sm text-muted dark:text-[#a3a69d]">No exercises linked to this routine.</p>
                    @else
                        <ul class="divide-y divide-line dark:divide-[#2a312b]">
                            @foreach ($routine->exercises as $exercise)
                                <li wire:key="routine-exercise-{{ $exercise->id }}" class="py-2.5">
                                    <a
                                        href="{{ route('exercises.show', $exercise) }}"
                                        class="text-sm font-medium text-pine hover:underline dark:text-[#9bc5b0]"
                                    >
                                        {{ $exercise->name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </dd>
            </div>
        </div>

        <div class="mt-6 flex items-center gap-3">
            @can('routines.update')
                <a
                    href="{{ route('routines.edit', $routine) }}"
                    class="inline-flex h-11 items-center justify-center rounded-lg bg-pine px-5 text-sm font-semibold text-white transition-colors hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:bg-[#e6e9e1] dark:text-[#121512] dark:hover:bg-white dark:focus-visible:ring-[#8fb7a3] dark:focus-visible:ring-offset-[#0f1210]"
                >
                    Edit routine
                </a>
            @endcan

            <a
                href="{{ route('routines.index') }}"
                class="inline-flex h-11 items-center justify-center rounded-lg border border-line bg-white px-5 text-sm font-semibold text-ink transition-colors hover:bg-[#ecebe4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:border-[#2a312b] dark:bg-[#171b18] dark:text-[#f0f1ec] dark:hover:bg-[#1f251f] dark:focus-visible:ring-offset-[#0f1210]"
            >
                Back to routines
            </a>
        </div>
    </div>
</x-dashboard.layout>
