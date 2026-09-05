<?php

namespace App\Domain\Appointment\Exceptions;

use Exception;

class ScheduleConflictException extends Exception
{
    public function __construct()
    {
        parent::__construct(
            'This practitioner already has an active appointment at that time. Please choose another time.'
        );
    }
}
