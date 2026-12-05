<?php

namespace App\Http\Requests;

use App\Models\Routine;
use App\Models\User;
use Illuminate\Validation\Rule;

class UpdateRoutineRequest extends StoreRoutineRequest
{
    /**
     * Hide routines that are not owned by the requester before validation.
     */
    public function authorize(): bool
    {
        /** @var User $user */
        $user = $this->user();
        $routine = $this->route('routine');

        abort_unless(
            $routine instanceof Routine
                && $routine->isCustom()
                && $routine->user_id === $user->id,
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
        $routine = $this->route('routine');

        /** @var User $user */
        $user = $this->user();

        $rules['name'] = [
            'required',
            'string',
            'max:255',
            Rule::unique('routines', 'name')
                ->where('user_id', $user->id)
                ->ignore($routine instanceof Routine ? $routine->id : null),
        ];

        return $rules;
    }
}
