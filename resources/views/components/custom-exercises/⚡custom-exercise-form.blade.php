<?php

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Enums\Muscle;
use App\Models\Equipment;
use App\Models\Exercise;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Component;

new class extends Component
{
    public ?Exercise $exercise = null;

    public string $name = '';

    public string $description = '';

    public string $exerciseType = '';

    public string $category = '';

    /** @var list<string> */
    public array $trackOptions = [];

    public string $primaryMuscle = '';

    /** @var list<string> */
    public array $secondaryMuscles = [];

    /** @var list<int> */
    public array $equipment = [];

    /**
     * Initialize the form for create or owned custom exercise edit mode.
     */
    public function mount(?Exercise $exercise = null): void
    {
        $this->owner();
        $this->exercise = $exercise;

        if ($exercise instanceof Exercise) {
            $this->ensureOwned($exercise);

            $this->name = $exercise->name;
            $this->description = $exercise->description ?? '';
            $this->exerciseType = $exercise->exercise_type->value;
            $this->category = $exercise->category->value;
            $this->trackOptions = $exercise->track_options;
            $this->primaryMuscle = $exercise->primary_muscle?->value ?? '';
            $this->secondaryMuscles = $exercise->secondary_muscles ?? [];
            $this->equipment = $exercise->equipment->pluck('id')->all();
        }
    }

    /**
     * Validation rules for creating or updating a custom exercise.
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
                Rule::unique('exercises', 'name')
                    ->where('user_id', $this->owner()->id)
                    ->ignore($this->exercise?->id),
            ],
            'description' => ['nullable', 'string'],
            'exerciseType' => ['required', Rule::enum(ExerciseType::class)],
            'category' => ['required', Rule::enum(ExerciseCategory::class)],
            'trackOptions' => [
                'required',
                'array',
                'min:1',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_array($value) && count($value) !== count(array_unique($value, SORT_REGULAR))) {
                        $fail("The {$attribute} field must not contain duplicate values.");
                    }
                },
            ],
            'trackOptions.*' => [Rule::enum(ExerciseTrackOption::class)],
            'primaryMuscle' => ['required', Rule::enum(Muscle::class)],
            'secondaryMuscles' => [
                'array',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_array($value) && count($value) !== count(array_unique($value, SORT_REGULAR))) {
                        $fail("The {$attribute} field must not contain duplicate values.");
                    }
                },
            ],
            'secondaryMuscles.*' => [Rule::enum(Muscle::class)],
            'equipment' => [
                'array',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (is_array($value) && count($value) !== count(array_unique($value, SORT_REGULAR))) {
                        $fail("The {$attribute} field must not contain duplicate values.");
                    }
                },
            ],
            'equipment.*' => ['integer', Rule::exists('equipment', 'id')],
        ];
    }

    /**
     * Save the custom exercise after validation and ownership authorization.
     */
    public function save(): void
    {
        if ($this->exercise instanceof Exercise) {
            $this->ensureOwned($this->exercise);
            $this->authorize('update', $this->exercise);
        }

        $validated = $this->validate();

        $attributes = [
            'name' => $validated['name'],
            'description' => $validated['description'] ?: null,
            'exercise_type' => ExerciseType::from($validated['exerciseType']),
            'category' => ExerciseCategory::from($validated['category']),
            'track_options' => array_values($validated['trackOptions']),
            'primary_muscle' => Muscle::from($validated['primaryMuscle']),
            'secondary_muscles' => array_values($validated['secondaryMuscles']),
        ];

        if ($this->exercise instanceof Exercise) {
            $this->exercise->update($attributes);
        } else {
            $this->exercise = $this->owner()->exercises()->create($attributes);
        }

        $this->exercise->syncEquipment($validated['equipment']);

        $this->redirectRoute('custom-exercises.index', navigate: true);
    }

    /**
     * The equipment available to assign to the exercise.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Equipment>
     */
    public function getEquipmentOptionsProperty()
    {
        return Equipment::query()->orderBy('name')->get();
    }

    /**
     * Return a 404 unless the exercise is custom and owned by this user.
     */
    private function ensureOwned(Exercise $exercise): void
    {
        abort_unless(
            $exercise->isCustom() && $exercise->user_id === $this->owner()->id,
            404,
        );
    }

    /**
     * Resolve the authenticated owner.
     */
    private function owner(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 401);

        return $user;
    }
};
?>

<div>
    <h1 class="text-2xl font-semibold tracking-[-0.03em] sm:text-3xl">
        {{ $exercise instanceof Exercise ? 'Edit exercise' : 'New exercise' }}
    </h1>
    <p class="mt-2 max-w-lg text-sm leading-6 text-muted dark:text-[#a3a69d]">
        {{ $exercise instanceof Exercise ? 'Update your custom exercise below.' : 'Add a private exercise to your personal library.' }}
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
            <label for="category" class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">Category</label>
            <select
                wire:model="category"
                id="category"
                class="mt-2 block h-11 w-full rounded-lg border border-field bg-white px-3.5 text-[15px] text-ink shadow-[0_1px_1px_rgba(23,25,21,0.03)] outline-none transition-colors focus:border-pine focus:ring-2 focus:ring-pine/15 dark:border-[#606b61] dark:bg-[#101411] dark:text-[#f0f1ec] dark:focus:border-[#8fb7a3] dark:focus:ring-[#8fb7a3]/15"
            >
                <option value="">Select a category</option>
                @foreach (ExerciseCategory::cases() as $category)
                    <option value="{{ $category->value }}">{{ $category->label() }}</option>
                @endforeach
            </select>
            @error('category')
                <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="primaryMuscle" class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">Primary muscle</label>
            <select
                wire:model="primaryMuscle"
                id="primaryMuscle"
                class="mt-2 block h-11 w-full rounded-lg border border-field bg-white px-3.5 text-[15px] text-ink shadow-[0_1px_1px_rgba(23,25,21,0.03)] outline-none transition-colors focus:border-pine focus:ring-2 focus:ring-pine/15 dark:border-[#606b61] dark:bg-[#101411] dark:text-[#f0f1ec] dark:focus:border-[#8fb7a3] dark:focus:ring-[#8fb7a3]/15"
            >
                <option value="">Select a primary muscle</option>
                @foreach (Muscle::cases() as $muscle)
                    <option value="{{ $muscle->value }}">{{ $muscle->label() }}</option>
                @endforeach
            </select>
            @error('primaryMuscle')
                <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <span class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">Secondary muscles</span>
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach (Muscle::cases() as $muscle)
                    <label class="flex items-start gap-2.5 rounded-lg border border-line bg-white px-3 py-2.5 dark:border-[#2a312b] dark:bg-[#101411]">
                        <input
                            wire:model="secondaryMuscles"
                            type="checkbox"
                            value="{{ $muscle->value }}"
                            class="mt-0.5 h-4 w-4 rounded border-field bg-white accent-pine focus:ring-2 focus:ring-pine/25 dark:border-[#606b61] dark:bg-[#171b18]"
                        >
                        <span class="text-sm text-ink dark:text-[#f0f1ec]">{{ $muscle->label() }}</span>
                    </label>
                @endforeach
            </div>
            @error('secondaryMuscles')
                <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
            @enderror
            @foreach ($secondaryMuscles as $index => $muscle)
                @error('secondaryMuscles.'.$index)
                    <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
                @enderror
            @endforeach
        </div>

        <div>
            <span class="block text-sm font-medium text-[#272a25] dark:text-[#e8eae3]">Equipment</span>
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach ($this->equipmentOptions as $equipmentOption)
                    <label class="flex items-start gap-2.5 rounded-lg border border-line bg-white px-3 py-2.5 dark:border-[#2a312b] dark:bg-[#101411]">
                        <input
                            wire:model="equipment"
                            type="checkbox"
                            value="{{ $equipmentOption->id }}"
                            class="mt-0.5 h-4 w-4 rounded border-field bg-white accent-pine focus:ring-2 focus:ring-pine/25 dark:border-[#606b61] dark:bg-[#171b18]"
                        >
                        <span class="text-sm text-ink dark:text-[#f0f1ec]">{{ $equipmentOption->name }}</span>
                    </label>
                @endforeach
            </div>
            @error('equipment')
                <p class="mt-1.5 text-xs font-medium leading-5 text-red-700 dark:text-red-300">{{ $message }}</p>
            @enderror
            @foreach ($equipment as $index => $equipmentId)
                @error('equipment.'.$index)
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
                href="{{ route('custom-exercises.index') }}"
                class="inline-flex h-11 items-center justify-center rounded-lg border border-line bg-white px-5 text-sm font-semibold text-ink transition-colors hover:bg-[#ecebe4] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pine/40 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas dark:border-[#2a312b] dark:bg-[#171b18] dark:text-[#f0f1ec] dark:hover:bg-[#1f251f] dark:focus-visible:ring-offset-[#0f1210]"
            >
                Cancel
            </a>
        </div>
    </form>
</div>
