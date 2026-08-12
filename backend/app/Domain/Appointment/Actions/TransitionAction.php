<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Exceptions\InvalidTransitionException;
use App\Models\Appointment;

abstract class TransitionAction
{
    // Deve ser chamado dentro de uma DB::transaction ja aberta pela Action.
    protected function lockAppointment(int $id): Appointment
    {
        return Appointment::whereKey($id)->lockForUpdate()->firstOrFail();
    }

    protected function assertTransitionAllowed(Appointment $appointment, AppointmentStatus $to): void
    {
        if (! $appointment->status->canTransitionTo($to)) {
            throw new InvalidTransitionException($appointment->status, $to);
        }
    }
}
