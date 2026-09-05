<?php

namespace App\Models;

use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $birth_date
 */
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'cpf',
        'phone',
        'email',
        'birth_date',
    ];

    /**
     * cpf_hash is an implementation detail (blind index for lookup/
     * uniqueness of the encrypted CPF) - it must never be exposed by any
     * endpoint, even if something in the future serializes the model
     * directly without going through PatientResource.
     */
    protected $hidden = ['cpf_hash'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            // Encrypted at rest (LGPD art. 5, II) - the cast transparently
            // decrypts when the attribute is read, so the rest of the code
            // (maskedCpf(), PatientResource, etc) keeps accessing $this->cpf
            // as plain text as usual. See
            // docs/adr/0006-cpf-encryption-at-rest.md.
            'cpf' => 'encrypted',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Patient $patient) {
            if ($patient->isDirty('cpf')) {
                $patient->cpf_hash = static::hashCpf($patient->cpf);
            }
        });
    }

    /**
     * Deterministic blind index of the CPF, used for lookup/uniqueness
     * without depending on the encrypted value (non-deterministic because of
     * the `encrypted` cast's random IV).
     */
    public static function hashCpf(string $cpf): string
    {
        return hash_hmac('sha256', $cpf, (string) config('patients.cpf_hash_key'));
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function maskedCpf(): string
    {
        return '***.***.***-'.substr($this->cpf, -2);
    }
}
