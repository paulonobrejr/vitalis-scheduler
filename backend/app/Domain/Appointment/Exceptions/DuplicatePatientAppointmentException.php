<?php

namespace App\Domain\Appointment\Exceptions;

use Exception;

class DuplicatePatientAppointmentException extends Exception
{
    public function __construct()
    {
        parent::__construct(
            'This patient already has an active appointment with this practitioner at that time.'
        );
    }
}
