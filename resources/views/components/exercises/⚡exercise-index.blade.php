<?php

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(as: 'search', except: '')]
    public string $search = '';

    #[Url(as: 'type', except: '')]
    public string $type = '';

    /**
     * Filter and paginate the exercises list.
     */
    #[Computed]
    public function exercises()
    {
        return Exercise::query()
            ->system()
            ->when($this->search, function ($query): void {
                $query->where('name', 'like', '%'.Str::lower($this->search).'%');
            })
            ->when($this->type, function ($query): void {
                $query->where('exercise_type', $this->type);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Delete an exercise after authorization and confirmation.
     */
    public function delete(int $id): void
    {
        $exercise = Exercise::query()->system()->findOrFail($id);

        $this->authorize('delete', $exercise);

        $exercise->delete();

        $this->dispatch('exercise-deleted');
    }

    /**
     * Reset the pagination when filters change.
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }
};
?>

<div>
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">Exercises</h1>
            <p class="mt-2 max-w-lg text-sm leading-6 text-muted dark:text-[#a3a69d]">
                Manage the reusable exercise library.
            </p>
        </div>

        @can('exercises.create')
            <a
                href="{{ route('exercises.create') }}"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-pine px-5 text-sm font-semibold text-white transition-colors hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:focus-visible:ring-[#8fb7a3] dark:focus-visible:ring-offset-[#0f1210]"
            >
                New exercise
            </a>
        @endcan
    </div>

    <div class="mt-8 flex flex-col gap-3 sm:flex-row">
        <input
            wire:model.live.debounce.300ms="search"
            type="search"
            placeholder="Search exercises..."
            class="h-11 w-full rounded-lg border border-field bg-white px-3.5 text-[15px] text-ink shadow-[0_1px_1px_rgba(23,25,21,0.03)] outline-none transition-colors placeholder:text-faint focus:border-pine focus:ring-2 focus:ring-pine/15 dark:border-[#606b61] dark:bg-[#101411] dark:text-[#f0f1ec] dark:placeholder:text-[#7f867c] dark:focus:border-[#8fb7a3] dark:focus:ring-[#8fb7a3]/15 sm:max-w-sm"
        >

        <select
            wire:model.live="type"
            class="h-11 w-full rounded-lg border border-field bg-white px-3.5 text-[15px] text-ink shadow-[0_1px_1px_rgba(23,25,21,0.03)] outline-none transition-colors focus:border-pine focus:ring-2 focus:ring-pine/15 dark:border-[#606b61] dark:bg-[#101411] dark:text-[#f0f1ec] dark:focus:border-[#8fb7a3] dark:focus:ring-[#8fb7a3]/15 sm:w-44"
        >
            <option value="">All types</option>
            @foreach (ExerciseType::cases() as $exerciseType)
                <option value="{{ $exerciseType->value }}">{{ $exerciseType->label() }}</option>
            @endforeach
        </select>
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-line bg-white dark:border-[#2a312b] dark:bg-[#171b18]">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-line bg-[#f8f9f6] text-xs font-semibold uppercase text-muted dark:border-[#2a312b] dark:bg-[#1f251f] dark:text-[#a3a69d]">
                    <tr>
                        <th class="px-5 py-3 font-medium">Name</th>
                        <th class="px-5 py-3 font-medium">Type</th>
                        <th class="px-5 py-3 font-medium">Categories</th>
                        <th class="px-5 py-3 font-medium">Track options</th>
                        <th class="px-5 py-3 text-right font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line dark:divide-[#2a312b]">
                    @forelse ($this->exercises as $exercise)
                        <tr wire:key="exercise-{{ $exercise->id }}">
                            <td class="px-5 py-3.5 font-medium">{{ $exercise->name }}</td>
                            <td class="px-5 py-3.5">
                                <span class="inline-flex items-center rounded-full border border-line bg-[#f8f9f6] px-2 py-0.5 text-xs font-medium dark:border-[#2a312b] dark:bg-[#1f251f]">
                                    {{ $exercise->exercise_type->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex max-w-xs flex-wrap gap-1.5">
                                    @foreach ($exercise->categories as $category)
                                        <span class="inline-flex items-center rounded-full bg-pine/10 px-2 py-0.5 text-xs font-medium text-pine dark:bg-white/10 dark:text-[#9bc5b0]">
                                            {{ ExerciseCategory::tryFrom($category)?->label() ?? $category }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex max-w-xs flex-wrap gap-1.5">
                                    @foreach ($exercise->track_options as $option)
                                        <span class="inline-flex items-center rounded-full bg-[#ecebe4] px-2 py-0.5 text-xs font-medium dark:bg-[#232a24]">
                                            {{ ExerciseTrackOption::tryFrom($option)?->label() ?? $option }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    @can('exercises.view')
                                        <a
                                            href="{{ route('exercises.show', $exercise) }}"
                                            class="inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-medium text-muted transition-colors hover:bg-[#f1f3ef] hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 dark:text-[#a3a69d] dark:hover:bg-[#232a24] dark:hover:text-[#f0f1ec]"
                                        >
                                            View
                                        </a>
                                    @endcan

                                    @can('exercises.update')
                                        <a
                                            href="{{ route('exercises.edit', $exercise) }}"
                                            class="inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-medium text-muted transition-colors hover:bg-[#f1f3ef] hover:text-ink focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 dark:text-[#a3a69d] dark:hover:bg-[#232a24] dark:hover:text-[#f0f1ec]"
                                        >
                                            Edit
                                        </a>
                                    @endcan

                                    @can('exercises.delete')
                                        <button
                                            type="button"
                                            wire:click="delete({{ $exercise->id }})"
                                            wire:confirm="Are you sure you want to delete this exercise?"
                                            class="inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-medium text-red-700 transition-colors hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600/40 dark:text-red-300 dark:hover:bg-red-950/40"
                                        >
                                            Delete
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-sm text-muted dark:text-[#a3a69d]">
                                No exercises found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($this->exercises->hasPages())
            <div class="border-t border-line px-5 py-4 dark:border-[#2a312b]">
                {{ $this->exercises->links() }}
            </div>
        @endif
    </div>
</div>
