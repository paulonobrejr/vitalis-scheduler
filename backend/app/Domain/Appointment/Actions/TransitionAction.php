<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Exceptions\InvalidTransitionException;
use App\Models\Appointment;

abstract class TransitionAction
{
    /**
     * Recarrega a consulta com lock pessimista - deve ser chamado sempre
     * dentro de uma DB::transaction ja aberta pela Action concreta.
     */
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
