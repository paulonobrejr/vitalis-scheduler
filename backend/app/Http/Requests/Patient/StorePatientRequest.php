<?php

namespace App\Http\Requests\Patient;

use App\Models\Patient;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StorePatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Patient::class);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // cpf is stored encrypted (cast `encrypted`, random IV on every
            // save) - Laravel's `unique` rule would compare against the
            // ciphertext at rest and never find a duplicate. Real uniqueness
            // is checked via cpf_hash, the deterministic blind index. See
            // docs/adr/0006-cpf-encryption-at-rest.md.
            'cpf' => ['required', 'digits:11', function ($attribute, $value, $fail) {
                if (Patient::query()->where('cpf_hash', Patient::hashCpf($value))->exists()) {
                    $fail('This CPF is already registered.');
                }
            }],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today'],
        ];
    }
}
