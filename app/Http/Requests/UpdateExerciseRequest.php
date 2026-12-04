<?php

namespace App\Http\Requests;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Validation\Rule;

class UpdateExerciseRequest extends StoreExerciseRequest
{
    /**
     * Hide exercises that are not owned by the requester before validation.
     */
    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->user();
        $exercise = $this->route('exercise');

        abort_unless(
            $exercise instanceof Exercise
                && $exercise->isCustom()
                && $exercise->user_id === $user->id,
            404,
        );

        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $exercise = $this->route('exercise');

        /** @var User $user */
        $user = $this->user();

        $rules['name'] = [
            'required',
            'string',
            'max:255',
            Rule::unique('exercises', 'name')
                ->where('user_id', $user->id)
                ->ignore($exercise instanceof Exercise ? $exercise->id : null),
        ];

        return $rules;
    }
}
