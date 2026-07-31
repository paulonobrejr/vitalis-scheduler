<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Support\Facades\DB;

class CompleteAppointmentAction extends TransitionAction
{
    public function execute(int $appointmentId, ?int $changedByUserId = null): Appointment
    {
        return DB::transaction(function () use ($appointmentId, $changedByUserId) {
            $appointment = $this->lockAppointment($appointmentId);

            $this->assertTransitionAllowed($appointment, AppointmentStatus::Completed);

            $appointment->transitionChangedByUserId = $changedByUserId;
            $appointment->status = AppointmentStatus::Completed;
            $appointment->save();

            return $appointment->fresh();
        });
    }
}
