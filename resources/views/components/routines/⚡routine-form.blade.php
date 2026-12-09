<?php

use App\Enums\ExerciseCategory;
use App\Models\Exercise;
use App\Models\Routine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public ?Routine $routine = null;

    public string $name = '';

    public string $description = '';

    /** @var list<int|string> */
    public array $selectedExercises = [];

    public string $search = '';

    /**
     * Initialize the form for create or edit mode.
     */
    public function mount(?Routine $routine = null): void
    {
        $this->routine = $routine;

        if ($routine instanceof Routine) {
            abort_unless($routine->isSystem(), 404);

            $this->name = $routine->name;
            $this->description = $routine->description ?? '';
            $this->selectedExercises = $routine->exercises()->pluck('exercises.id')->all();
        }
    }

    /**
     * Get a page of exercises available for selection, filtered by the search term.
     */
    #[Computed]
    public function exercises()
    {
        return Exercise::query()
            ->system()
            ->withCount('likers')
            ->withExists([
                'likers as liked_by_current_user' => fn ($query) => $query->where('users.id', auth()->id()),
            ])
            ->when($this->search, function ($query): void {
                $query->where('name', 'like', '%'.Str::lower($this->search).'%');
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();
    }

    /**
     * Get the exercises that are currently selected, in their routine order.
     */
    #[Computed]
    public function selectedExerciseList()
    {
        $selectedIds = array_values(array_map(
            fn (int|string $id): int => (int) $id,
            $this->selectedExercises,
        ));

        $exercises = Exercise::query()
            ->system()
            ->whereIn('id', $selectedIds)
            ->get()
            ->keyBy('id');

        return collect($selectedIds)
            ->map(fn (int $id) => $exercises->get($id))
            ->filter()
            ->values();
    }

    /**
     * Move a selected exercise to a new position in the routine order.
     */
    public function sortExercise(int|string $exerciseId, int $position): void
    {
        $id = (int) $exerciseId;

        $selectedIds = array_values(array_map(
            fn (int|string $selectedId): int => (int) $selectedId,
            $this->selectedExercises,
        ));

        if (! in_array($id, $selectedIds, true)) {
            return;
        }

        $selectedIds = array_values(array_filter(
            $selectedIds,
            fn (int $selectedId): bool => $selectedId !== $id,
        ));

        array_splice($selectedIds, $position, 0, [$id]);

        $this->selectedExercises = $selectedIds;
    }

    /**
     * Remove an exercise from the selection.
     */
    public function removeExercise(int $id): void
    {
        $this->selectedExercises = array_values(array_filter(
            $this->selectedExercises,
            fn (int|string $selectedId): bool => (int) $selectedId !== $id,
        ));
    }

    /**
     * Reset the exercise list pagination when the search term changes.
     */
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * Validation rules for creating or updating a routine.
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('routines', 'name')->whereNull('user_id')->ignore($this->routine?->id),
            ],
            'description' => ['nullable', 'string'],
            'selectedExercises' => [
                'array',
                function (string $attribute, array $value, \Closure $fail): void {
                    if (count($value) !== count(array_unique($value, SORT_REGULAR))) {
                        $fail("The {$attribute} field must not contain duplicate values.");
                    }
                },
            ],
            'selectedExercises.*' => [
                'integer',
                Rule::exists('exercises', 'id')->whereNull('user_id'),
            ],
        ];
    }

    /**
     * Save the routine after validation and authorization.
     */
    public function save(): void
    {
        if ($this->routine instanceof Routine) {
            abort_unless($this->routine->isSystem(), 404);
            $this->authorize('update', $this->routine);
        } else {
            $this->authorize('routines.create');
        }

        $validated = $this->validate();

        $attributes = [
            'name' => $validated['name'],
            'description' => $validated['description'] ?: null,
        ];

        DB::transaction(function () use ($attributes, $validated): void {
            if ($this->routine instanceof Routine) {
                $this->routine->update($attributes);
            } else {
                $this->routine = Routine::query()->create($attributes);
            }

            $this->routine->syncExercises($validated['selectedExercises'] ?? []);
        });

        $this->redirectRoute('routines.index', navigate: true);
    }
};
?>

<div>
    <h1 class="text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">
        {{ $routine instanceof Routine ? 'Edit routine' : 'New routine' }}
    </h1>
    <p class="mt-2 max-w-lg text-sm leading-6 text-muted dark:text-[#a3a69d]">
        {{ $routine instanceof Routine ? 'Update the routine details below.' : 'Add a new routine and select its exercises.' }}
    </p>

    <form wire:submit="save" class="mt-8 max-w-2xl space-y-6">
        <div>
            <label for="name" class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">Name</label>
            <input
                wire:model="name"
                id="name"
                type="text"
                class="mt-2 block h-11 w-full rounded-lg border border-field bg-white px-3.5 text-[15px] text-ink shadow-[0_1px_1px_rgba(23,25,21,0.03)] outline-none transition-colors placeholder:text-faint focus:border-pine focus:ring-2 focus:ring-pine/15 dark:border-[#606b61] dark:bg-[#101411] dark:text-[#f0f1ec] dark:placeholder:text-[#7f867c] dark:focus:border-[#8fb7a3] dark:focus:ring-[#8fb7a3]/15"
            >
            @error('name')
                <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">Description</label>
            <textarea
                wire:model="description"
                id="description"
                rows="4"
                class="mt-2 block w-full rounded-lg border border-field bg-white px-3.5 py-2.5 text-[15px] text-ink shadow-[0_1px_1px_rgba(23,25,21,0.03)] outline-none transition-colors placeholder:text-faint focus:border-pine focus:ring-2 focus:ring-pine/15 dark:border-[#606b61] dark:bg-[#101411] dark:text-[#f0f1ec] dark:placeholder:text-[#7f867c] dark:focus:border-[#8fb7a3] dark:focus:ring-[#8fb7a3]/15"
            ></textarea>
            @error('description')
                <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="flex items-baseline justify-between gap-3">
                <span class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">Exercises</span>
                <span class="text-xs font-medium text-muted dark:text-[#a3a69d]">{{ count($selectedExercises) }} selected</span>
            </div>
            <p class="mt-1 text-xs text-muted dark:text-[#a3a69d]">Select the exercises that belong to this routine.</p>

            <input
                wire:model.live.debounce.300ms="search"
                wire:keydown.enter.prevent
                type="search"
                placeholder="Search exercises..."
                class="mt-3 block h-11 w-full rounded-lg border border-field bg-white px-3.5 text-[15px] text-ink shadow-[0_1px_1px_rgba(23,25,21,0.03)] outline-none transition-colors placeholder:text-faint focus:border-pine focus:ring-2 focus:ring-pine/15 dark:border-[#606b61] dark:bg-[#101411] dark:text-[#f0f1ec] dark:placeholder:text-[#7f867c] dark:focus:border-[#8fb7a3] dark:focus:ring-[#8fb7a3]/15"
            >

            @if ($this->exercises->isEmpty())
                <p class="mt-3 rounded-lg border border-line bg-white px-3.5 py-3 text-sm text-muted dark:border-[#2a312b] dark:bg-[#101411] dark:text-[#a3a69d]">
                    {{ $search !== '' ? 'No exercises match your search.' : 'No exercises are available.' }}
                </p>
            @else
                <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($this->exercises as $exercise)
                        <div
                            wire:key="exercise-option-{{ $exercise->id }}"
                            class="flex items-start justify-between gap-3 rounded-lg border border-line bg-white px-3 py-2.5 dark:border-[#2a312b] dark:bg-[#101411]"
                        >
                            <label class="flex min-w-0 items-start gap-2.5">
                                <input
                                    wire:model.live="selectedExercises"
                                    type="checkbox"
                                    value="{{ $exercise->id }}"
                                    class="mt-0.5 h-4 w-4 rounded border-field bg-white accent-pine focus:ring-2 focus:ring-pine/25 dark:border-[#606b61] dark:bg-[#171b18]"
                                >
                                <span class="min-w-0">
                                    <span class="block text-sm text-ink dark:text-[#f0f1ec]">{{ $exercise->name }}</span>
                                    <span class="mt-1 flex flex-wrap gap-1">
                                        <span class="inline-flex items-center rounded-full border border-line px-1.5 py-0.5 text-[11px] text-muted dark:border-[#2a312b] dark:text-[#a3a69d]">
                                            {{ $exercise->exercise_type->label() }}
                                        </span>
                                        @foreach ($exercise->categories as $category)
                                            <span class="inline-flex items-center rounded-full bg-pine/10 px-1.5 py-0.5 text-[11px] text-pine dark:bg-white/10 dark:text-[#9bc5b0]">
                                                {{ ExerciseCategory::tryFrom($category)?->label() ?? $category }}
                                            </span>
                                        @endforeach
                                    </span>
                                </span>
                            </label>

                            <livewire:exercises.exercise-like-button
                                :exercise-id="$exercise->id"
                                :liked="(bool) $exercise->liked_by_current_user"
                                :like-count="$exercise->likers_count"
                                wire:key="exercise-like-{{ $exercise->id }}"
                            />
                        </div>
                    @endforeach
                </div>

                @if ($this->exercises->hasPages())
                    <div class="mt-4">
                        {{ $this->exercises->links() }}
                    </div>
                @endif
            @endif

            @if ($this->selectedExerciseList->isNotEmpty())
                <div class="mt-4 overflow-hidden rounded-lg border border-line bg-white dark:border-[#2a312b] dark:bg-[#101411]">
                    <div class="flex items-center justify-between border-b border-line bg-[#f8f9f6] px-3 py-2 dark:border-[#2a312b] dark:bg-[#1f251f]">
                        <span class="text-xs font-semibold uppercase text-muted dark:text-[#a3a69d]">Routine order</span>
                        <span class="text-xs text-muted dark:text-[#a3a69d]">Drag to reorder</span>
                    </div>

                    <ul wire:sort="sortExercise" class="divide-y divide-line dark:divide-[#2a312b]">
                        @foreach ($this->selectedExerciseList as $position => $selectedExercise)
                            <li
                                wire:key="selected-exercise-{{ $selectedExercise->id }}"
                                wire:sort:item="{{ $selectedExercise->id }}"
                                class="flex items-center gap-3 bg-white px-3 py-2.5 dark:bg-[#101411]"
                            >
                                <span class="cursor-grab select-none text-muted dark:text-[#7f867c]" aria-hidden="true">⠿</span>
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-pine/10 text-xs font-semibold text-pine dark:bg-white/10 dark:text-[#9bc5b0]">
                                    {{ $position + 1 }}
                                </span>
                                <span class="min-w-0 flex-1 text-sm font-medium text-ink dark:text-[#f0f1ec]">{{ $selectedExercise->name }}</span>
                                <button
                                    type="button"
                                    wire:sort:ignore
                                    wire:click="removeExercise({{ $selectedExercise->id }})"
                                    aria-label="Remove {{ $selectedExercise->name }}"
                                    class="inline-flex h-7 items-center rounded-lg px-2 text-xs font-medium text-red-700 transition-colors hover:bg-red-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-red-600/40 dark:text-red-300 dark:hover:bg-red-950/40"
                                >
                                    Remove
                                </button>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @error('selectedExercises')
                <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
            @enderror
            @foreach ($selectedExercises as $index => $exerciseId)
                @error('selectedExercises.'.$index)
                    <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            @endforeach
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button
                type="submit"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-pine px-5 text-sm font-semibold text-white shadow-[0_1px_2px_rgba(23,25,21,0.12)] transition-colors hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:bg-[#e6e9e1] dark:text-[#121512] dark:hover:bg-white dark:focus-visible:ring-[#8fb7a3] dark:focus-visible:ring-offset-[#0f1210]"
            >
                {{ $routine instanceof Routine ? 'Update routine' : 'Create routine' }}
            </button>

            <a
                href="{{ route('routines.index') }}"
                class="inline-flex h-11 items-center justify-center rounded-lg border border-line bg-white px-5 text-sm font-semibold text-ink transition-colors hover:bg-[#ecebe4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:border-[#2a312b] dark:bg-[#171b18] dark:text-[#f0f1ec] dark:hover:bg-[#1f251f] dark:focus-visible:ring-offset-[#0f1210]"
            >
                Cancel
            </a>
        </div>
    </form>
</div>
