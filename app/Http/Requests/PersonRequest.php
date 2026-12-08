<?php

namespace App\Http\Requests;

use App\Models\Person;
use App\Rules\NoParentCycle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a person for both store and update.
 */
class PersonRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $person = $this->route('person');

        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'birth_year' => ['nullable', 'integer', 'min:1', 'max:'.now()->year],
            'parent_id' => [
                'bail',
                'nullable',
                'integer',
                Rule::exists('people', 'id'),
                new NoParentCycle($person instanceof Person ? $person : null),
            ],
        ];
    }
}
