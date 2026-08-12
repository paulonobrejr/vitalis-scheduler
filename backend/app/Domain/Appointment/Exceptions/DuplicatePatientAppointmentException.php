<?php

namespace App\Domain\Appointment\Exceptions;

use Exception;

class DuplicatePatientAppointmentException extends Exception
{
    public function __construct()
    {
        parent::__construct(
            'Este paciente já possui uma consulta ativa com este profissional nesse horário.'
        );
    }
}
