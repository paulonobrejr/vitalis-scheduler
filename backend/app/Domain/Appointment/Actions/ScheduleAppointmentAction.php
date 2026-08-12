<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Concerns\DetectsDatabaseConflicts;
use App\Domain\Appointment\Concerns\PreventsDuplicatePatientBooking;
use App\Domain\Appointment\Exceptions\DuplicatePatientAppointmentException;
use App\Domain\Appointment\Exceptions\OutsideAvailabilityException;
use App\Models\Appointment;
use App\Models\Practitioner;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

// Nao checa conflito de agenda entre pacientes DIFERENTES aqui de proposito -
// varias "Scheduled" concorrentes de pacientes diferentes podem coexistir; o
// conflito de profissional e arbitrado so na confirmacao (ConfirmAppointmentAction).
// O que este Action bloqueia e o MESMO paciente duplicar a solicitacao para o
// mesmo profissional/horario - ver ExclusionConstraint em
// 2026_08_12_000001_add_patient_practitioner_active_slot_exclusion_constraint.
class ScheduleAppointmentAction
{
    use DetectsDatabaseConflicts;
    use PreventsDuplicatePatientBooking;

    public function execute(
        int $patientId,
        int $practitionerId,
        Carbon $scheduledAt,
        ?int $durationMinutes = null,
    ): Appointment {
        $durationMinutes ??= config('appointments.default_duration_minutes');

        // 3 tentativas: a exclusion constraint via GiST pode fazer duas
        // transacoes concorrentes se travarem mutuamente ao checar
        // sobreposicao (SQLSTATE 40P01, "deadlock detected") - o Postgres
        // aborta uma das duas para destravar, e o Laravel reexecuta a
        // closure automaticamente (ver mesma logica em ConfirmAppointmentAction).
        return DB::transaction(function () use ($patientId, $practitionerId, $scheduledAt, $durationMinutes) {
            $practitioner = Practitioner::findOrFail($practitionerId);

            if (! $practitioner->hasAvailabilityFor($scheduledAt, $durationMinutes)) {
                throw new OutsideAvailabilityException;
            }

            $this->assertNoDuplicateForPatient($patientId, $practitionerId, $scheduledAt, $durationMinutes);

            try {
                return Appointment::create([
                    'patient_id' => $patientId,
                    'practitioner_id' => $practitionerId,
                    'scheduled_at' => $scheduledAt,
                    'duration_minutes' => $durationMinutes,
                    'status' => AppointmentStatus::Scheduled,
                ]);
            } catch (QueryException $e) {
                if (! $this->isConflictViolation($e)) {
                    throw $e;
                }

                // Arbitro final para o caso em que a checagem acima nao pegou
                // o conflito (duas requisicoes praticamente simultaneas).
                throw new DuplicatePatientAppointmentException;
            }
        }, 3);
    }
}
