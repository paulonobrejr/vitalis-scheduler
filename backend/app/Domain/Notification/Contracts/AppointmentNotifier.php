<?php

namespace App\Domain\Notification\Contracts;

use App\Models\Appointment;

/**
 * Isola o dominio de agendamento do mecanismo real de notificacao (e-mail,
 * SMS, WhatsApp...). As Actions dependem apenas deste contrato; trocar o
 * canal de notificacao e uma questao de trocar o binding no
 * AppServiceProvider, sem tocar em nenhuma regra de negocio.
 * Ver docs/adr/0003-isolamento-da-notificacao.md.
 */
interface AppointmentNotifier
{
    public function notifyStatusChanged(Appointment $appointment): void;
}
