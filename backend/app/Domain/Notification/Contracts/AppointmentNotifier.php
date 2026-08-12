<?php

namespace App\Domain\Notification\Contracts;

use App\Models\Appointment;

// Ver docs/adr/0003-isolamento-da-notificacao.md.
interface AppointmentNotifier
{
    public function notifyStatusChanged(Appointment $appointment): void;
}
