<?php

namespace App\Console\Commands;

use App\Domain\Appointment\Actions\ConfirmAppointmentAction;
use App\Domain\Appointment\Exceptions\ScheduleConflictException;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Comando auxiliar usado apenas pelo teste de concorrencia
 * (AppointmentConcurrencyTest): dispara a confirmacao em um processo PHP
 * separado, com sua propria conexao de banco, para simular duas
 * requisicoes HTTP realmente simultaneas tentando confirmar o mesmo
 * horario - algo que uma unica requisicao de teste nao consegue reproduzir
 * de verdade, ja que roda numa unica conexao/processo sequencial.
 */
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
