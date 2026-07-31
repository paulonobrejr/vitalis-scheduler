<?php

namespace App\Domain\Notification\Channels;

use App\Domain\Notification\Contracts\AppointmentNotifier;
use App\Models\Appointment;
use App\Notifications\AppointmentStatusChangedNotification;
use Illuminate\Support\Facades\Notification;

class MailAppointmentNotifier implements AppointmentNotifier
{
    public function notifyStatusChanged(Appointment $appointment): void
    {
        Notification::route('mail', $appointment->patient->email)
            ->notify(new AppointmentStatusChangedNotification($appointment));
    }
}
