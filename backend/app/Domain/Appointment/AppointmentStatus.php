<?php

namespace App\Domain\Appointment;

/**
 * Modela o ciclo de vida da consulta como uma maquina de estados finita.
 * Cada valor sabe para quais outros valores pode transicionar - a fonte
 * unica de verdade sobre transicoes validas fica aqui, nao espalhada
 * pelos controllers ou pelas Actions.
 */
enum AppointmentStatus: string
{
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    /**
     * Status que ainda ocupam um horario na agenda do profissional.
     * Usado pela checagem de conflito de agenda.
     */
    public static function activeStates(): array
    {
        return [self::Scheduled, self::Confirmed, self::InProgress];
    }

    public static function finalStates(): array
    {
        return [self::Completed, self::Rescheduled, self::Cancelled, self::NoShow];
    }

    /**
     * Status que efetivamente geram conflito de agenda: uma consulta so
     * "trava" o horario do profissional depois de confirmada. Varias
     * consultas "Agendada" podem coexistir no mesmo horario (pedidos
     * concorrentes ainda nao confirmados) - so uma vence a confirmacao.
     */
    public static function conflictingStates(): array
    {
        return [self::Confirmed, self::InProgress];
    }

    public function isFinal(): bool
    {
        return in_array($this, self::finalStates(), true);
    }

    /**
     * @return AppointmentStatus[] status para os quais esta transicao e permitida.
     */
    public function transitionsTo(): array
    {
        return match ($this) {
            self::Scheduled => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::InProgress, self::Rescheduled, self::Cancelled, self::NoShow],
            self::InProgress => [self::Completed],
            self::Completed, self::Rescheduled, self::Cancelled, self::NoShow => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->transitionsTo(), true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Agendada',
            self::Confirmed => 'Confirmada',
            self::InProgress => 'Em Atendimento',
            self::Completed => 'Realizada',
            self::Rescheduled => 'Remarcada',
            self::Cancelled => 'Cancelada',
            self::NoShow => 'Não Compareceu',
        };
    }

    /**
     * Descricao curta em linguagem natural, usada para mensagens de erro e
     * tooltips na interface, para nao expor jargao tecnico ao usuario final.
     */
    public function description(): string
    {
        return match ($this) {
            self::Scheduled => 'Consulta criada, aguardando confirmação de horário.',
            self::Confirmed => 'Horário confirmado para paciente e profissional.',
            self::InProgress => 'Atendimento em andamento.',
            self::Completed => 'Atendimento concluído.',
            self::Rescheduled => 'Consulta remarcada para um novo horário.',
            self::Cancelled => 'Consulta cancelada.',
            self::NoShow => 'Paciente não compareceu ao horário confirmado.',
        };
    }
}
