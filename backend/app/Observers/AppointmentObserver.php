<?php

namespace App\Observers;

use App\Models\Appointment;
use App\Models\AppointmentStatusHistory;

/**
 * Grava a trilha de auditoria da consulta automaticamente: uma entrada e
 * criada sempre que o status muda, sem que cada Action precise se
 * preocupar em fazer esse registro manualmente. Isso garante que nenhuma
 * mudanca de status escape do historico, mesmo que uma nova forma de
 * alterar o status seja adicionada no futuro.
 */
class AppointmentObserver
{
    public function created(Appointment $appointment): void
    {
        AppointmentStatusHistory::create([
            'appointment_id' => $appointment->id,
            'from_status' => null,
            'to_status' => $appointment->status,
            'reason' => $appointment->transitionReason,
            'changed_by_user_id' => $appointment->transitionChangedByUserId,
            'created_at' => now(),
        ]);
    }

    public function updated(Appointment $appointment): void
    {
        if (! $appointment->wasChanged('status')) {
            return;
        }

        AppointmentStatusHistory::create([
            'appointment_id' => $appointment->id,
            'from_status' => $appointment->getOriginal('status'),
            'to_status' => $appointment->status,
            'reason' => $appointment->transitionReason,
            'changed_by_user_id' => $appointment->transitionChangedByUserId,
            'created_at' => now(),
        ]);
    }
}
