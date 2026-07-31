<?php

namespace App\Domain\Appointment\Exceptions;

use Exception;

class ScheduleConflictException extends Exception
{
    public function __construct()
    {
        parent::__construct(
            'Este profissional já possui uma consulta ativa nesse horário. Escolha outro horário.'
        );
    }
}
