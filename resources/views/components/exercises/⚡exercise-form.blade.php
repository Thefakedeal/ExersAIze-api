<?php

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Models\Exercise;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public ?Exercise $exercise = null;

    public string $name = '';

    public string $description = '';

    public string $exerciseType = '';

    /** @var list<string> */
    public array $categories = [];

    /** @var list<string> */
    public array $trackOptions = [];

    /**
     * Initialize the form for create or edit mode.
     */
    public function mount(?Exercise $exercise = null): void
    {
        $this->exercise = $exercise;

        if ($exercise instanceof Exercise) {
            abort_unless($exercise->isSystem(), 404);

            $this->name = $exercise->name;
            $this->description = $exercise->description ?? '';
            $this->exerciseType = $exercise->exercise_type->value;
            $this->categories = $exercise->categories;
            $this->trackOptions = $exercise->track_options;
        }
    }

    /**
     * Validation rules for creating or updating an exercise.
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
                Rule::unique('exercises', 'name')->whereNull('user_id')->ignore($this->exercise?->id),
            ],
            'description' => ['nullable', 'string'],
            'exerciseType' => ['required', Rule::enum(ExerciseType::class)],
            'categories' => [
                'required',
                'array',
                'min:1',
                function (string $attribute, array $value, \Closure $fail): void {
                    if (count($value) !== count(array_unique($value))) {
                        $fail("The {$attribute} field must not contain duplicate values.");
                    }
                },
            ],
            'categories.*' => [Rule::enum(ExerciseCategory::class)],
            'trackOptions' => [
                'required',
                'array',
                'min:1',
                function (string $attribute, array $value, \Closure $fail): void {
                    if (count($value) !== count(array_unique($value))) {
                        $fail("The {$attribute} field must not contain duplicate values.");
                    }
                },
            ],
            'trackOptions.*' => [Rule::enum(ExerciseTrackOption::class)],
        ];
    }

    /**
     * Save the exercise after validation and authorization.
     */
    public function save(): void
    {
        if ($this->exercise instanceof Exercise) {
            abort_unless($this->exercise->isSystem(), 404);
            $this->authorize('update', $this->exercise);
        } else {
            $this->authorize('exercises.create');
        }

        $validated = $this->validate();

        $attributes = [
            'name' => $validated['name'],
            'description' => $validated['description'] ?: null,
            'exercise_type' => ExerciseType::from($validated['exerciseType']),
            'categories' => array_values($validated['categories']),
            'track_options' => array_values($validated['trackOptions']),
        ];

        if ($this->exercise instanceof Exercise) {
            $this->exercise->update($attributes);
        } else {
            $this->exercise = Exercise::query()->create($attributes);
        }

        $this->redirectRoute('exercises.index', navigate: true);
    }
};
?>

<div>
    <h1 class="text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">
        {{ $exercise instanceof Exercise ? 'Edit exercise' : 'New exercise' }}
    </h1>
    <p class="mt-2 max-w-lg text-sm leading-6 text-muted dark:text-[#a3a69d]">
        {{ $exercise instanceof Exercise ? 'Update the exercise details below.' : 'Add a new exercise to the library.' }}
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
            <label for="exerciseType" class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">Exercise type</label>
            <select
                wire:model="exerciseType"
                id="exerciseType"
                class="mt-2 block h-11 w-full rounded-lg border border-field bg-white px-3.5 text-[15px] text-ink shadow-[0_1px_1px_rgba(23,25,21,0.03)] outline-none transition-colors focus:border-pine focus:ring-2 focus:ring-pine/15 dark:border-[#606b61] dark:bg-[#101411] dark:text-[#f0f1ec] dark:focus:border-[#8fb7a3] dark:focus:ring-[#8fb7a3]/15"
            >
                <option value="">Select a type</option>
                @foreach (ExerciseType::cases() as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endforeach
            </select>
            @error('exerciseType')
                <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <span class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">Categories</span>
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach (ExerciseCategory::cases() as $category)
                    <label class="flex items-start gap-2.5 rounded-lg border border-line bg-white px-3 py-2.5 dark:border-[#2a312b] dark:bg-[#101411]">
                        <input
                            wire:model="categories"
                            type="checkbox"
                            value="{{ $category->value }}"
                            class="mt-0.5 h-4 w-4 rounded border-field bg-white accent-pine focus:ring-2 focus:ring-pine/25 dark:border-[#606b61] dark:bg-[#171b18]"
                        >
                        <span class="text-sm text-ink dark:text-[#f0f1ec]">{{ $category->label() }}</span>
                    </label>
                @endforeach
            </div>
            @error('categories')
                <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
            @enderror
            @foreach ($categories as $index => $category)
                @error('categories.'.$index)
                    <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            @endforeach
        </div>

        <div>
            <span class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">Tracking options</span>
            <div class="mt-3 flex flex-wrap gap-3">
                @foreach (ExerciseTrackOption::cases() as $option)
                    <label class="flex items-center gap-2.5 rounded-lg border border-line bg-white px-3 py-2.5 dark:border-[#2a312b] dark:bg-[#101411]">
                        <input
                            wire:model="trackOptions"
                            type="checkbox"
                            value="{{ $option->value }}"
                            class="h-4 w-4 rounded border-field bg-white accent-pine focus:ring-2 focus:ring-pine/25 dark:border-[#606b61] dark:bg-[#171b18]"
                        >
                        <span class="text-sm text-ink dark:text-[#f0f1ec]">{{ $option->label() }}</span>
                    </label>
                @endforeach
            </div>
            @error('trackOptions')
                <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
            @enderror
            @foreach ($trackOptions as $index => $option)
                @error('trackOptions.'.$index)
                    <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            @endforeach
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button
                type="submit"
                class="inline-flex h-11 items-center justify-center rounded-lg bg-pine px-5 text-sm font-semibold text-white shadow-[0_1px_2px_rgba(23,25,21,0.12)] transition-colors hover:bg-pine-deep focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:bg-[#e6e9e1] dark:text-[#121512] dark:hover:bg-white dark:focus-visible:ring-[#8fb7a3] dark:focus-visible:ring-offset-[#0f1210]"
            >
                {{ $exercise instanceof Exercise ? 'Update exercise' : 'Create exercise' }}
            </button>

            <a
                href="{{ route('exercises.index') }}"
                class="inline-flex h-11 items-center justify-center rounded-lg border border-line bg-white px-5 text-sm font-semibold text-ink transition-colors hover:bg-[#ecebe4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:border-[#2a312b] dark:bg-[#171b18] dark:text-[#f0f1ec] dark:hover:bg-[#1f251f] dark:focus-visible:ring-offset-[#0f1210]"
            >
                Cancel
            </a>
        </div>
    </form>
</div>
