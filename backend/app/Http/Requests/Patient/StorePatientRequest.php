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
            // cpf e armazenado cifrado (cast `encrypted`, IV aleatorio a
            // cada save) - a regra `unique` do Laravel compararia contra o
            // ciphertext em repouso e nunca encontraria duplicata. A
            // unicidade real e verificada via cpf_hash, o indice cego
            // deterministico. Ver docs/adr/0006-criptografia-de-cpf-em-repouso.md.
            'cpf' => ['required', 'digits:11', function ($attribute, $value, $fail) {
                if (Patient::query()->where('cpf_hash', Patient::hashCpf($value))->exists()) {
                    $fail('Este CPF já está cadastrado.');
                }
            }],
            'phone' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:255'],
            'birth_date' => ['required', 'date', 'before:today'],
        ];
    }
}
