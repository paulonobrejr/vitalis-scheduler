<?php

namespace App\Domain\Notification\Contracts;

use App\Models\Appointment;

// See docs/adr/0003-notification-isolation.md.
interface AppointmentNotifier
{
    public function notifyStatusChanged(Appointment $appointment): void;
}
