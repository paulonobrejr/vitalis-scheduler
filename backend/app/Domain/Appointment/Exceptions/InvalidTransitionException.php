<?php

namespace App\Domain\Appointment\Exceptions;

use App\Domain\Appointment\AppointmentStatus;
use Exception;

class InvalidTransitionException extends Exception
{
    public function __construct(AppointmentStatus $from, AppointmentStatus $to)
    {
        parent::__construct(
            "Cannot move an appointment from \"{$from->label()}\" to \"{$to->label()}\"."
        );
    }
}
