<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateRoutineRequest extends StoreRoutineRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        $rules['name'] = [
            'required',
            'string',
            'max:255',
            Rule::unique('routines', 'name')->ignore($this->route('routine')),
        ];

        return $rules;
    }
}
