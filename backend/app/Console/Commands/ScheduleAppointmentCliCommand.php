<?php

namespace App\Console\Commands;

use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\Appointment\Exceptions\DuplicatePatientAppointmentException;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// Usado por AppointmentConcurrencyTest para agendar em um processo PHP
// separado, simulando duas requisições realmente simultâneas do mesmo
// paciente para o mesmo profissional/horário.
#[Signature('appointments:schedule-cli {patientId} {practitionerId} {scheduledAt}')]
#[Description('Agenda uma consulta via CLI, usado por testes de concorrência')]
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
