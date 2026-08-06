<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Exceptions\ScheduleConflictException;
use App\Domain\Notification\Contracts\AppointmentNotifier;
use App\Models\Appointment;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

// Estrategia de concorrencia detalhada em docs/adr/0002.
class ConfirmAppointmentAction extends TransitionAction
{
    public function __construct(private readonly AppointmentNotifier $notifier) {}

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
                throw new ScheduleConflictException;
            }

            $appointment->transitionChangedByUserId = $changedByUserId;
            $appointment->status = AppointmentStatus::Confirmed;

            try {
                $appointment->save();
            } catch (UniqueConstraintViolationException) {
                // Arbitro final para o caso em que a checagem acima nao pegou o conflito.
                throw new ScheduleConflictException;
            }

            return $appointment->fresh();
        });

        // Apos o commit: falha no envio nao deve reverter a confirmacao.
        $this->notifier->notifyStatusChanged($appointment);

        return $appointment;
    }
}
