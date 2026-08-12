<?php

namespace App\Domain\Appointment;

enum AppointmentStatus: string
{
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Rescheduled = 'rescheduled';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public static function activeStates(): array
    {
        return [self::Scheduled, self::Confirmed, self::InProgress];
    }

    public static function finalStates(): array
    {
        return [self::Completed, self::Rescheduled, self::Cancelled, self::NoShow];
    }

    // So a partir de Confirmed a consulta trava o horario; varias "Scheduled"
    // concorrentes podem coexistir até a confirmacao.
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
