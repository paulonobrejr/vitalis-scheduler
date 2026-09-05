<?php

namespace App\Domain\Appointment\Concerns;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Exceptions\DuplicatePatientAppointmentException;
use App\Models\Appointment;
use Carbon\Carbon;

/**
 * Used by ScheduleAppointmentAction and RescheduleAppointmentAction - both
 * create a new "Scheduled" appointment, and neither should allow the SAME
 * patient to end up with two identical active requests (same practitioner,
 * overlapping time). Optimistic check, no lock - the final arbiter under
 * real concurrency is the database exclusion constraint (see
 * DetectsDatabaseConflicts and migration
 * 2026_08_12_000001_add_patient_practitioner_active_slot_exclusion_constraint).
 */
trait PreventsDuplicatePatientBooking
{
    /**
     * Classic interval overlap check: [start1, end1) and [start2, end2)
     * intersect if start1 < end2 AND start2 < end1.
     */
    protected function assertNoDuplicateForPatient(
        int $patientId,
        int $practitionerId,
        Carbon $scheduledAt,
        int $durationMinutes,
        ?int $excludingAppointmentId = null,
    ): void {
        $endsAt = $scheduledAt->copy()->addMinutes($durationMinutes);

        $duplicate = Appointment::query()
            ->where('patient_id', $patientId)
            ->where('practitioner_id', $practitionerId)
            ->when($excludingAppointmentId, fn ($query, $id) => $query->where('id', '!=', $id))
            ->whereIn('status', array_map(fn (AppointmentStatus $s) => $s->value, AppointmentStatus::activeStates()))
            ->where('scheduled_at', '<', $endsAt)
            ->whereRaw("scheduled_at + (duration_minutes * interval '1 minute') > ?", [$scheduledAt])
            ->exists();

        if ($duplicate) {
            throw new DuplicatePatientAppointmentException;
        }
    }
}
