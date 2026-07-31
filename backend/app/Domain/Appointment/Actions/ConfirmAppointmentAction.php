<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Exceptions\ScheduleConflictException;
use App\Domain\Notification\Contracts\AppointmentNotifier;
use App\Models\Appointment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Confirma uma consulta - o ponto do ciclo de vida onde o conflito de
 * agenda e de fato arbitrado. Ver docs/adr/0002-concorrencia-no-conflito-de-agenda.md
 * para a explicacao completa da estrategia de dupla camada usada aqui:
 * checagem otimista (lockForUpdate) + unique index parcial no banco como
 * arbitro final para o caso de "phantom read" entre duas consultas que
 * ainda nao existiam como confirmadas quando cada transacao leu o estado.
 */
class ConfirmAppointmentAction extends TransitionAction
{
    public function __construct(private readonly AppointmentNotifier $notifier)
    {
    }

    public function execute(int $appointmentId, ?int $changedByUserId = null): Appointment
    {
        $appointment = DB::transaction(function () use ($appointmentId, $changedByUserId) {
            $appointment = $this->lockAppointment($appointmentId);

            $this->assertTransitionAllowed($appointment, AppointmentStatus::Confirmed);

            $conflict = Appointment::query()
                ->where('practitioner_id', $appointment->practitioner_id)
                ->where('scheduled_at', $appointment->scheduled_at)
                ->where('id', '!=', $appointment->id)
                ->whereIn('status', array_map(fn (AppointmentStatus $s) => $s->value, AppointmentStatus::conflictingStates()))
                ->lockForUpdate()
                ->exists();

            if ($conflict) {
                throw new ScheduleConflictException();
            }

            $appointment->transitionChangedByUserId = $changedByUserId;
            $appointment->status = AppointmentStatus::Confirmed;

            try {
                $appointment->save();
            } catch (UniqueConstraintViolationException) {
                // Nenhuma das duas consultas concorrentes tinha status "confirmed"
                // no momento da checagem acima (ambas ainda "scheduled"), entao a
                // consulta de conflito nao encontrou nada para travar. A unique
                // constraint do banco e quem realmente arbitra esse caso.
                throw new ScheduleConflictException();
            }

            return $appointment->fresh();
        });

        // Disparada apos o commit: uma falha no envio nunca deve reverter a
        // confirmacao, e o job so entra na fila se a transacao realmente vingou.
        $this->notifier->notifyStatusChanged($appointment);

        return $appointment;
    }
}
