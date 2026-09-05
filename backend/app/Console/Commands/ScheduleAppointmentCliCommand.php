<?php

namespace App\Console\Commands;

use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\Appointment\Exceptions\DuplicatePatientAppointmentException;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// Used by AppointmentConcurrencyTest to schedule from a separate PHP
// process, simulating two genuinely simultaneous requests from the same
// patient for the same practitioner/time.
#[Signature('appointments:schedule-cli {patientId} {practitionerId} {scheduledAt}')]
#[Description('Schedules an appointment via CLI, used by concurrency tests')]
class ScheduleAppointmentCliCommand extends Command
{
    public function handle(ScheduleAppointmentAction $action): int
    {
        try {
            $action->execute(
                (int) $this->argument('patientId'),
                (int) $this->argument('practitionerId'),
                Carbon::parse($this->argument('scheduledAt')),
            );
            $this->line('SCHEDULED');

            return self::SUCCESS;
        } catch (DuplicatePatientAppointmentException) {
            $this->line('CONFLICT');

            return self::FAILURE;
        }
    }
}
