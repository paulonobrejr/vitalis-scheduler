<?php

namespace App\Http\Requests\Practitioner;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePractitionerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isReception();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'specialty' => ['required', 'string', 'max:255'],
            'availabilities' => ['sometimes', 'array'],
            'availabilities.*.weekday' => ['required_with:availabilities', 'integer', 'between:0,6'],
            'availabilities.*.starts_at' => ['required_with:availabilities', 'date_format:H:i'],
            'availabilities.*.ends_at' => ['required_with:availabilities', 'date_format:H:i', 'after:availabilities.*.starts_at'],
        ];
    }
}
