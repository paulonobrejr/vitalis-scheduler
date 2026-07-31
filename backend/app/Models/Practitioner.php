<?php

namespace App\Models;

use Carbon\Carbon;
use Database\Factories\PractitionerFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Practitioner extends Model
{
    /** @use HasFactory<PractitionerFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
        'specialty',
    ];

    /**
     * @return HasMany<Availability, $this>
     */
    public function availabilities(): HasMany
    {
        return $this->hasMany(Availability::class);
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * Verifica se o intervalo [inicio, inicio + duracao) cabe inteiramente
     * dentro de uma janela de atendimento cadastrada para o profissional.
     * Assume que uma consulta nao atravessa duas janelas nem a meia-noite.
     */
    public function hasAvailabilityFor(Carbon $start, int $durationMinutes): bool
    {
        $end = $start->copy()->addMinutes($durationMinutes);
        $weekday = (int) $start->format('w');

        return $this->availabilities()
            ->where('weekday', $weekday)
            ->where('starts_at', '<=', $start->format('H:i:s'))
            ->where('ends_at', '>=', $end->format('H:i:s'))
            ->exists();
    }
}
