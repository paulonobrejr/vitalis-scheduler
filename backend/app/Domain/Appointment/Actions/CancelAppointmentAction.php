<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\CancellationInitiator;
use App\Domain\Notification\Contracts\AppointmentNotifier;
use App\Models\Appointment;
use Illuminate\Support\Facades\DB;

class CancelAppointmentAction extends TransitionAction
{
    public function __construct(private readonly AppointmentNotifier $notifier)
    {
    }

    public function execute(
        int $appointmentId,
        CancellationInitiator $initiator,
        string $reason,
        ?int $changedByUserId = null,
    ): Appointment {
        $appointment = DB::transaction(function () use ($appointmentId, $initiator, $reason, $changedByUserId) {
            $appointment = $this->lockAppointment($appointmentId);

            $this->assertTransitionAllowed($appointment, AppointmentStatus::Cancelled);

            $appointment->transitionReason = $reason;
            $appointment->transitionChangedByUserId = $changedByUserId;
            $appointment->status = AppointmentStatus::Cancelled;
            $appointment->cancellation_initiator = $initiator;
            $appointment->cancellation_reason = $reason;
            $appointment->cancelled_at = now();
            $appointment->save();

            return $appointment->fresh();
        });

        $this->notifier->notifyStatusChanged($appointment);

        return $appointment;
    }
}
