<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoutineRequest extends FormRequest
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
                Rule::unique('routines', 'name')->where('user_id', $user->id),
            ],
            'description' => ['nullable', 'string'],
            'exercises' => [
                'array',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_array($value) && count($value) !== count(array_unique($value, SORT_REGULAR))) {
                        $fail('The exercises field must not contain duplicate values.');
                    }
                },
            ],
            'exercises.*' => [
                'integer',
                Rule::exists('exercises', 'id')->where(function ($query) use ($user): void {
                    $query->whereNull('user_id')
                        ->orWhere('user_id', $user->id);
                }),
            ],
        ];
    }
}
