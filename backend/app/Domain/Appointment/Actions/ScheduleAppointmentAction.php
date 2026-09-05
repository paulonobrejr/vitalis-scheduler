<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Concerns\DetectsDatabaseConflicts;
use App\Domain\Appointment\Concerns\PreventsDuplicatePatientBooking;
use App\Domain\Appointment\Exceptions\DuplicatePatientAppointmentException;
use App\Domain\Appointment\Exceptions\OutsideAvailabilityException;
use App\Models\Appointment;
use App\Models\Practitioner;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// Deliberately does not check for schedule conflicts between DIFFERENT
// patients here - multiple concurrent "Scheduled" appointments from different
// patients can coexist; the practitioner conflict is only arbitrated at
// confirmation time (ConfirmAppointmentAction). What this Action blocks is
// the SAME patient duplicating the request for the same practitioner/time -
// see the exclusion constraint in
// 2026_08_12_000001_add_patient_practitioner_active_slot_exclusion_constraint.
class ScheduleAppointmentAction
{
    use DetectsDatabaseConflicts;
    use PreventsDuplicatePatientBooking;

    public function execute(
        int $patientId,
        int $practitionerId,
        Carbon $scheduledAt,
        ?int $durationMinutes = null,
    ): Appointment {
        $durationMinutes ??= config('appointments.default_duration_minutes');

        // 3 attempts: the exclusion constraint via GiST can make two
        // concurrent transactions deadlock each other while checking for
        // overlap (SQLSTATE 40P01, "deadlock detected") - Postgres aborts one
        // of them to break the deadlock, and Laravel automatically retries
        // the closure (see the same logic in ConfirmAppointmentAction).
        return DB::transaction(function () use ($patientId, $practitionerId, $scheduledAt, $durationMinutes) {
            $practitioner = Practitioner::findOrFail($practitionerId);

            if (! $practitioner->hasAvailabilityFor($scheduledAt, $durationMinutes)) {
                throw new OutsideAvailabilityException;
            }

            $this->assertNoDuplicateForPatient($patientId, $practitionerId, $scheduledAt, $durationMinutes);

            try {
                return Appointment::create([
                    'patient_id' => $patientId,
                    'practitioner_id' => $practitionerId,
                    'scheduled_at' => $scheduledAt,
                    'duration_minutes' => $durationMinutes,
                    'status' => AppointmentStatus::Scheduled,
                ]);
            } catch (QueryException $e) {
                if (! $this->isConflictViolation($e)) {
                    throw $e;
                }

                // Final arbiter for the case where the check above missed the
                // conflict (two nearly simultaneous requests).
                throw new DuplicatePatientAppointmentException;
            }
        }, 3);
    }
}
