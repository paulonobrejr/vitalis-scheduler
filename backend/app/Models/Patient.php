<?php

namespace App\Models;

use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * cpf_hash e um detalhe de implementacao (indice cego para lookup/
     * unicidade do CPF cifrado) - nunca deve ser exposto por nenhum
     * endpoint, mesmo que no futuro algum serializar o model direto sem
     * passar por PatientResource.
     */
    protected $hidden = ['cpf_hash'];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            // Criptografado em repouso (LGPD art. 5o, II) - o cast decripta
            // de forma transparente ao ler o atributo, entao o restante do
            // codigo (maskedCpf(), PatientResource, etc) continua
            // acessando $this->cpf como texto simples normalmente. Ver
            // docs/adr/0006-criptografia-de-cpf-em-repouso.md.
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
     * Indice cego deterministico do CPF, usado para lookup/unicidade sem
     * depender do valor cifrado (nao deterministico por causa do IV
     * aleatorio do cast `encrypted`).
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

    /**
     * Minimizacao de dados sensiveis (LGPD art. 5o, II): expoe apenas os 2
     * digitos verificadores, suficientes para conferencia visual rapida.
     */
    public function maskedCpf(): string
    {
        return '***.***.***-'.substr($this->cpf, -2);
    }
}
