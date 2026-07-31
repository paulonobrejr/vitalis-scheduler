<?php

namespace App\Notifications;

use App\Domain\Appointment\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Roda em fila (ShouldQueue): confirmar, cancelar ou remarcar uma consulta
 * nunca fica esperando o envio do e-mail terminar, e uma eventual falha do
 * servidor de e-mail nao derruba a requisicao nem corrompe o status da
 * consulta - o job so tenta de novo (retry), sem afetar o dominio.
 */
class AppointmentStatusChangedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(private readonly Appointment $appointment)
    {
    }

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
        $when = $appointment->scheduled_at->translatedFormat('d/m/Y \à\s H:i');

        $message = (new MailMessage)
            ->subject("Sua consulta está \"{$appointment->status->label()}\"")
            ->greeting("Olá, {$appointment->patient->name}!")
            ->line("Sua consulta com {$appointment->practitioner->name} em {$when} agora está: {$appointment->status->label()}.")
            ->line($appointment->status->description());

        if ($appointment->status === AppointmentStatus::Cancelled && $appointment->cancellation_reason) {
            $message->line("Motivo do cancelamento: {$appointment->cancellation_reason}");
        }

        return $message;
    }
}
