<?php

namespace App\Models;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\CancellationInitiator;
use App\Observers\AppointmentObserver;
use Carbon\Carbon;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property AppointmentStatus $status
 * @property CancellationInitiator|null $cancellation_initiator
 * @property Carbon $scheduled_at
 * @property Carbon|null $cancelled_at
 */
#[ObservedBy(AppointmentObserver::class)]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    /**
     * Contexto da transicao em curso, usado pelo AppointmentObserver para
     * gravar o histórico de status. Sao propriedades PHP normais (nao
     * atributos Eloquent), entao nunca sao persistidas na tabela appointments.
     */
    public ?string $transitionReason = null;

    public ?int $transitionChangedByUserId = null;

    protected $fillable = [
        'patient_id',
        'practitioner_id',
        'scheduled_at',
        'duration_minutes',
        'status',
        'rescheduled_from_id',
        'cancellation_initiator',
        'cancellation_reason',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'cancellation_initiator' => CancellationInitiator::class,
        ];
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<Practitioner, $this>
     */
    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Practitioner::class);
    }

    /**
     * @return BelongsTo<Appointment, $this>
     */
    public function rescheduledFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rescheduled_from_id');
    }

    /**
     * @return HasOne<Appointment, $this>
     */
    public function rescheduledTo(): HasOne
    {
        return $this->hasOne(self::class, 'rescheduled_from_id');
    }

    /**
     * @return HasMany<AppointmentStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        // Desempata por id quando duas transicoes acontecem no mesmo segundo
        // (granularidade do timestamp), para manter a ordem cronologica real.
        return $this->hasMany(AppointmentStatusHistory::class)->latest('created_at')->latest('id');
    }

    public function endsAt(): Carbon
    {
        return $this->scheduled_at->copy()->addMinutes($this->duration_minutes);
    }

    /**
     * Um cancelamento e considerado "em cima da hora" quando feito com menos
     * horas de antecedencia do que o limite configurado. O sistema apenas
     * distingue os dois casos, sem aplicar cobranca de multa.
     */
    public function isLateCancellation(): bool
    {
        $reference = $this->cancelled_at ?? now();
        $noticeHours = config('appointments.cancellation_notice_hours');

        return $reference->diffInHours($this->scheduled_at, false) < $noticeHours;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(
            fn (AppointmentStatus $status) => $status->value,
            AppointmentStatus::activeStates(),
        ));
    }
}
