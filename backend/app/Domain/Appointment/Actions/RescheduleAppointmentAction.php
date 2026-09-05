<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Concerns\DetectsDatabaseConflicts;
use App\Domain\Appointment\Concerns\PreventsDuplicatePatientBooking;
use App\Domain\Appointment\Exceptions\DuplicatePatientAppointmentException;
use App\Domain\Appointment\Exceptions\OutsideAvailabilityException;
use App\Domain\Notification\Contracts\AppointmentNotifier;
use App\Models\Appointment;
use App\Models\Practitioner;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// The original appointment becomes "Rescheduled" (final state); a new
// appointment is created with the new time, preserving the record instead of
// overwriting it.
class RescheduleAppointmentAction extends TransitionAction
{
    use DetectsDatabaseConflicts;
    use PreventsDuplicatePatientBooking;

    public function __construct(private readonly AppointmentNotifier $notifier) {}

    public function execute(int $appointmentId, Carbon $newScheduledAt, ?int $changedByUserId = null): Appointment
    {
        // 3 attempts: same logic as ConfirmAppointmentAction/ScheduleAppointmentAction
        // - the exclusion constraint via GiST can deadlock two concurrent
        // transactions (SQLSTATE 40P01), and Laravel retries automatically.
        $newAppointment = DB::transaction(function () use ($appointmentId, $newScheduledAt, $changedByUserId) {
            $original = $this->lockAppointment($appointmentId);

            $this->assertTransitionAllowed($original, AppointmentStatus::Rescheduled);

            $practitioner = Practitioner::findOrFail($original->practitioner_id);

            if (! $practitioner->hasAvailabilityFor($newScheduledAt, $original->duration_minutes)) {
                throw new OutsideAvailabilityException;
            }

            $this->assertNoDuplicateForPatient(
                $original->patient_id,
                $original->practitioner_id,
                $newScheduledAt,
                $original->duration_minutes,
                excludingAppointmentId: $original->id,
            );

            try {
                $newAppointment = Appointment::create([
                    'patient_id' => $original->patient_id,
                    'practitioner_id' => $original->practitioner_id,
                    'scheduled_at' => $newScheduledAt,
                    'duration_minutes' => $original->duration_minutes,
                    'status' => AppointmentStatus::Scheduled,
                    'rescheduled_from_id' => $original->id,
                ]);
            } catch (QueryException $e) {
                if (! $this->isConflictViolation($e)) {
                    throw $e;
                }

                throw new DuplicatePatientAppointmentException;
            }

            $original->transitionReason = "Rescheduled to appointment #{$newAppointment->id}.";
            $original->transitionChangedByUserId = $changedByUserId;
            $original->status = AppointmentStatus::Rescheduled;
            $original->save();

            return $newAppointment->fresh();
        }, 3);

        $this->notifier->notifyStatusChanged($newAppointment);

        return $newAppointment;
    }
}
