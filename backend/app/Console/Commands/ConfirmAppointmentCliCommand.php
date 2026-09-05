<?php

namespace App\Console\Commands;

use App\Domain\Appointment\Actions\ConfirmAppointmentAction;
use App\Domain\Appointment\Exceptions\ScheduleConflictException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// Used by AppointmentConcurrencyTest to confirm from a separate PHP
// process, simulating two genuinely simultaneous requests.
#[Signature('appointments:confirm-cli {appointmentId}')]
#[Description('Confirms an appointment via CLI, used by concurrency tests')]
class ConfirmAppointmentCliCommand extends Command
{
    public function handle(ConfirmAppointmentAction $action): int
    {
        try {
            $action->execute((int) $this->argument('appointmentId'));
            $this->line('CONFIRMED');

            return self::SUCCESS;
        } catch (ScheduleConflictException) {
            $this->line('CONFLICT');

            return self::FAILURE;
        }
    }
}
