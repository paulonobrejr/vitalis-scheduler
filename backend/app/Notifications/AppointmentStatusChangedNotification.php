<?php

namespace App\Notifications;

use App\Domain\Appointment\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AppointmentStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(private readonly Appointment $appointment) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appointment = $this->appointment;
        $when = $appointment->scheduled_at->translatedFormat('M j, Y \a\t H:i');

        $message = (new MailMessage)
            ->subject("Your appointment is now \"{$appointment->status->label()}\"")
            ->greeting("Hello, {$appointment->patient->name}!")
            ->line("Your appointment with {$appointment->practitioner->name} on {$when} is now: {$appointment->status->label()}.")
            ->line($appointment->status->description());

        if ($appointment->status === AppointmentStatus::Cancelled && $appointment->cancellation_reason) {
            $message->line("Cancellation reason: {$appointment->cancellation_reason}");
        }

        return $message;
    }
}
