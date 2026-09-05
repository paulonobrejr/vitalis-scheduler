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

    // Only from Confirmed onward does the appointment lock the time slot;
    // multiple concurrent "Scheduled" appointments can coexist until confirmation.
    public static function conflictingStates(): array
    {
        return [self::Confirmed, self::InProgress];
    }

    public function isFinal(): bool
    {
        return in_array($this, self::finalStates(), true);
    }

    /**
     * @return AppointmentStatus[] statuses this transition is allowed to move to.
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
            self::Scheduled => 'Scheduled',
            self::Confirmed => 'Confirmed',
            self::InProgress => 'In Progress',
            self::Completed => 'Completed',
            self::Rescheduled => 'Rescheduled',
            self::Cancelled => 'Cancelled',
            self::NoShow => 'No-Show',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Scheduled => 'Appointment created, awaiting time slot confirmation.',
            self::Confirmed => 'Time slot confirmed for patient and practitioner.',
            self::InProgress => 'Appointment currently in progress.',
            self::Completed => 'Appointment completed.',
            self::Rescheduled => 'Appointment rescheduled to a new time slot.',
            self::Cancelled => 'Appointment cancelled.',
            self::NoShow => 'Patient did not show up for the confirmed time slot.',
        };
    }
}
