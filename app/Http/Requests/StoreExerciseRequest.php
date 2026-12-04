<?php

namespace App\Http\Requests;

use App\Enums\ExerciseCategory;
use App\Enums\ExerciseTrackOption;
use App\Enums\ExerciseType;
use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExerciseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('exercises', 'name')->where('user_id', $user->id),
            ],
            'description' => ['nullable', 'string'],
            'exercise_type' => ['required', Rule::enum(ExerciseType::class)],
            'categories' => [
                'required',
                'array',
                'min:1',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_array($value) && count($value) !== count(array_unique($value, SORT_REGULAR))) {
                        $fail("The {$attribute} field must not contain duplicate values.");
                    }
                },
            ],
            'categories.*' => [Rule::enum(ExerciseCategory::class)],
            'track_options' => [
                'required',
                'array',
                'min:1',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_array($value) && count($value) !== count(array_unique($value, SORT_REGULAR))) {
                        $fail("The {$attribute} field must not contain duplicate values.");
                    }
                },
            ],
            'track_options.*' => [Rule::enum(ExerciseTrackOption::class)],
        ];
    }
}
