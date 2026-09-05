<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Concerns\DetectsDatabaseConflicts;
use App\Domain\Appointment\Exceptions\ScheduleConflictException;
use App\Domain\Notification\Contracts\AppointmentNotifier;
use App\Models\Appointment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// Concurrency strategy detailed in docs/adr/0002 and docs/adr/0005.
class ConfirmAppointmentAction extends TransitionAction
{
    use DetectsDatabaseConflicts;

    public function __construct(private readonly AppointmentNotifier $notifier) {}

    public function execute(int $appointmentId, ?int $changedByUserId = null): Appointment
    {
        // 3 attempts: an exclusion constraint via GiST (unlike a plain unique
        // index) can make two concurrent transactions deadlock each other while
        // checking for overlap (SQLSTATE 40P01, "deadlock detected") - Postgres
        // aborts one of them to break the deadlock. Laravel detects this
        // SQLSTATE and automatically retries the closure; on retry, the
        // optimistic check below already sees the winning appointment as
        // confirmed and reports the conflict correctly through the normal path.
        $appointment = DB::transaction(function () use ($appointmentId, $changedByUserId) {
            $appointment = $this->lockAppointment($appointmentId);

            $this->assertTransitionAllowed($appointment, AppointmentStatus::Confirmed);

            $endsAt = $appointment->endsAt();

            // Classic interval overlap check: [start1, end1) and
            // [start2, end2) intersect if start1 < end2 AND start2 < end1.
            $conflict = Appointment::query()
                ->where('practitioner_id', $appointment->practitioner_id)
                ->where('id', '!=', $appointment->id)
                ->whereIn('status', array_map(fn (AppointmentStatus $s) => $s->value, AppointmentStatus::conflictingStates()))
                ->where('scheduled_at', '<', $endsAt)
                ->whereRaw("scheduled_at + (duration_minutes * interval '1 minute') > ?", [$appointment->scheduled_at])
                ->lockForUpdate()
                ->exists();

            if ($conflict) {
                throw new ScheduleConflictException;
            }

            $appointment->transitionChangedByUserId = $changedByUserId;
            $appointment->status = AppointmentStatus::Confirmed;

            try {
                $appointment->save();
            } catch (QueryException $e) {
                if (! $this->isConflictViolation($e)) {
                    throw $e;
                }

                // Final arbiter for the case where the check above missed the conflict.
                throw new ScheduleConflictException;
            }

            return $appointment->fresh();
        }, 3);

        // After commit: a delivery failure must not roll back the confirmation.
        $this->notifier->notifyStatusChanged($appointment);

        return $appointment;
    }
}
