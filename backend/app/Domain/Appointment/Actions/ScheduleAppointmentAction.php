<?php

namespace App\Domain\Appointment\Actions;

use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\Exceptions\OutsideAvailabilityException;
use App\Models\Appointment;
use App\Models\Practitioner;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

// Nao checa conflito de agenda aqui de proposito - varias "Scheduled"
// concorrentes podem coexistir; o conflito e arbitrado so na confirmacao.
class ScheduleAppointmentAction
{
    public function execute(
        int $patientId,
        int $practitionerId,
        Carbon $scheduledAt,
        ?int $durationMinutes = null,
    ): Appointment {
        $durationMinutes ??= config('appointments.default_duration_minutes');

        return DB::transaction(function () use ($patientId, $practitionerId, $scheduledAt, $durationMinutes) {
            $practitioner = Practitioner::findOrFail($practitionerId);

            if (! $practitioner->hasAvailabilityFor($scheduledAt, $durationMinutes)) {
                throw new OutsideAvailabilityException;
            }

            return Appointment::create([
                'patient_id' => $patientId,
                'practitioner_id' => $practitionerId,
                'scheduled_at' => $scheduledAt,
                'duration_minutes' => $durationMinutes,
                'status' => AppointmentStatus::Scheduled,
            ]);
        });
    }
}
