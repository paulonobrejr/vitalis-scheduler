<?php

namespace App\Domain\Appointment\Concerns;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Exceptions\DuplicatePatientAppointmentException;
use App\Models\Appointment;
use Carbon\Carbon;

/**
 * Usado por ScheduleAppointmentAction e RescheduleAppointmentAction - ambos
 * criam uma consulta "Scheduled" nova, e nenhum dos dois deve permitir que o
 * MESMO paciente fique com duas solicitações ativas idênticas (mesmo
 * profissional, horário sobreposto). Checagem otimista, sem lock - o árbitro
 * final sob concorrência real é a exclusion constraint do banco (ver
 * DetectsDatabaseConflicts e a migration
 * 2026_08_12_000001_add_patient_practitioner_active_slot_exclusion_constraint).
 */
trait PreventsDuplicatePatientBooking
{
    /**
     * Sobreposição de intervalos clássica: [inicio1, fim1) e [inicio2, fim2)
     * se cruzam se inicio1 < fim2 E inicio2 < fim1.
     */
    protected function assertNoDuplicateForPatient(
        int $patientId,
        int $practitionerId,
        Carbon $scheduledAt,
        int $durationMinutes,
        ?int $excludingAppointmentId = null,
    ): void {
        $endsAt = $scheduledAt->copy()->addMinutes($durationMinutes);

        $duplicate = Appointment::query()
            ->where('patient_id', $patientId)
            ->where('practitioner_id', $practitionerId)
            ->when($excludingAppointmentId, fn ($query, $id) => $query->where('id', '!=', $id))
            ->whereIn('status', array_map(fn (AppointmentStatus $s) => $s->value, AppointmentStatus::activeStates()))
            ->where('scheduled_at', '<', $endsAt)
            ->whereRaw("scheduled_at + (duration_minutes * interval '1 minute') > ?", [$scheduledAt])
            ->exists();

        if ($duplicate) {
            throw new DuplicatePatientAppointmentException;
        }
    }
}
