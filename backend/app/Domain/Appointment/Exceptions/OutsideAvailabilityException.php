<?php

namespace App\Domain\Appointment\Exceptions;

use Exception;

class OutsideAvailabilityException extends Exception
{
    public function __construct()
    {
        parent::__construct(
            'Este horário está fora da janela de atendimento cadastrada para o profissional.'
        );
    }
}
