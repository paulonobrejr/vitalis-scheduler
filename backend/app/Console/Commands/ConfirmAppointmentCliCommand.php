<?php

namespace App\Console\Commands;

use App\Domain\Appointment\Actions\ConfirmAppointmentAction;
use App\Domain\Appointment\Exceptions\ScheduleConflictException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// Usado por AppointmentConcurrencyTest para confirmar em um processo PHP
// separado, simulando duas requisicoes realmente simultaneas.
#[Signature('appointments:confirm-cli {appointmentId}')]
#[Description('Confirma uma consulta via CLI, usado por testes de concorrência')]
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
