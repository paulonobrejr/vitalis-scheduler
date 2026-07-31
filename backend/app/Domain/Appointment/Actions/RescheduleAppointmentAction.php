<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Exceptions\OutsideAvailabilityException;
use App\Domain\Notification\Contracts\AppointmentNotifier;
use App\Models\Appointment;
use App\Models\Practitioner;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Remarca uma consulta: a consulta original e marcada como "Remarcada"
 * (estado final) e uma nova consulta e criada com o novo horario,
 * preservando o registro original em vez de sobrescreve-lo -
 * rastreabilidade exigida pela regra de negocio.
 */
class RescheduleAppointmentAction extends TransitionAction
{
    public function __construct(private readonly AppointmentNotifier $notifier)
    {
    }

    public function execute(int $appointmentId, Carbon $newScheduledAt, ?int $changedByUserId = null): Appointment
    {
        $newAppointment = DB::transaction(function () use ($appointmentId, $newScheduledAt, $changedByUserId) {
            $original = $this->lockAppointment($appointmentId);

            $this->assertTransitionAllowed($original, AppointmentStatus::Rescheduled);

            $practitioner = Practitioner::findOrFail($original->practitioner_id);

            if (! $practitioner->hasAvailabilityFor($newScheduledAt, $original->duration_minutes)) {
                throw new OutsideAvailabilityException();
            }

            $newAppointment = Appointment::create([
                'patient_id' => $original->patient_id,
                'practitioner_id' => $original->practitioner_id,
                'scheduled_at' => $newScheduledAt,
                'duration_minutes' => $original->duration_minutes,
                'status' => AppointmentStatus::Scheduled,
                'rescheduled_from_id' => $original->id,
            ]);

            $original->transitionReason = "Remarcada para a consulta #{$newAppointment->id}.";
            $original->transitionChangedByUserId = $changedByUserId;
            $original->status = AppointmentStatus::Rescheduled;
            $original->save();

            return $newAppointment->fresh();
        });

        $this->notifier->notifyStatusChanged($newAppointment);

        return $newAppointment;
    }
}
