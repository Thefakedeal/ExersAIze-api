@php
    use App\Enums\ExerciseTrackOption;
    use App\Enums\Muscle;
@endphp

<x-dashboard.layout title="{{ $exercise->name }}">
    <div class="max-w-2xl">
        <div class="flex items-center gap-2 text-sm text-muted dark:text-[#a3a69d]">
            <a href="{{ route('custom-exercises.index') }}" class="hover:text-ink hover:underline dark:hover:text-[#f0f1ec]">My Exercises</a>
            <span aria-hidden="true">/</span>
            <span class="text-ink dark:text-[#f0f1ec]">{{ $exercise->name }}</span>
        </div>

        <h1 class="mt-4 text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">{{ $exercise->name }}</h1>
        <p class="mt-2 text-sm text-muted dark:text-[#a3a69d]">Custom exercise</p>

        <div class="mt-6 space-y-6 rounded-xl border border-line bg-white p-6 dark:border-[#2a312b] dark:bg-[#171b18]">
            <div>
                <dt class="text-xs font-semibold uppercase text-muted dark:text-[#a3a69d]">Exercise type</dt>
                <dd class="mt-1.5 text-sm">{{ $exercise->exercise_type->label() }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase text-muted dark:text-[#a3a69d]">Description</dt>
                <dd class="mt-1.5 text-sm leading-6">{{ $exercise->description ?: 'No description provided.' }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase text-muted dark:text-[#a3a69d]">Category</dt>
                <dd class="mt-1.5 text-sm">{{ $exercise->category->label() }}</dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase text-muted dark:text-[#a3a69d]">Primary muscle</dt>
                <dd class="mt-1.5 text-sm">
                    {{ $exercise->primary_muscle?->label() ?? 'Not specified.' }}
                </dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase text-muted dark:text-[#a3a69d]">Secondary muscles</dt>
                <dd class="mt-1.5 flex flex-wrap gap-1.5">
                    @forelse ($exercise->secondary_muscles ?? [] as $muscle)
                        <span class="inline-flex items-center rounded-full bg-pine/10 px-2 py-0.5 text-xs font-medium text-pine dark:bg-white/10 dark:text-[#9bc5b0]">
                            {{ Muscle::tryFrom($muscle)?->label() ?? $muscle }}
                        </span>
                    @empty
                        <span class="text-sm text-muted dark:text-[#a3a69d]">None</span>
                    @endforelse
                </dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase text-muted dark:text-[#a3a69d]">Equipment</dt>
                <dd class="mt-1.5 flex flex-wrap gap-1.5">
                    @forelse ($exercise->equipment as $equipment)
                        <span class="inline-flex items-center rounded-full bg-[#ecebe4] px-2 py-0.5 text-xs font-medium dark:bg-[#232a24]">
                            {{ $equipment->name }}
                        </span>
                    @empty
                        <span class="text-sm text-muted dark:text-[#a3a69d]">None</span>
                    @endforelse
                </dd>
            </div>

            <div>
                <dt class="text-xs font-semibold uppercase text-muted dark:text-[#a3a69d]">Tracking options</dt>
                <dd class="mt-1.5 flex flex-wrap gap-1.5">
                    @foreach ($exercise->track_options as $option)
                        <span class="inline-flex items-center rounded-full bg-[#ecebe4] px-2 py-0.5 text-xs font-medium dark:bg-[#232a24]">
                            {{ ExerciseTrackOption::tryFrom($option)?->label() ?? $option }}
                        </span>
                    @endforeach
                </dd>
            </div>
        </div>

        <div class="mt-6 flex items-center gap-3">
            <a
                href="{{ route('custom-exercises.edit', $exercise) }}"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-pine px-5 text-sm font-semibold text-white transition-colors hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:bg-[#e6e9e1] dark:text-[#121512] dark:hover:bg-white dark:focus-visible:ring-[#8fb7a3] dark:focus-visible:ring-offset-[#0f1210]"
            >
                Edit exercise
            </a>

            <a
                href="{{ route('custom-exercises.index') }}"
                class="inline-flex h-11 items-center justify-center rounded-lg border border-line bg-white px-5 text-sm font-semibold text-ink transition-colors hover:bg-[#ecebe4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:border-[#2a312b] dark:bg-[#171b18] dark:text-[#f0f1ec] dark:hover:bg-[#1f251f] dark:focus-visible:ring-offset-[#0f1210]"
            >
                Back to my exercises
            </a>
        </div>
    </div>
</x-dashboard.layout>
