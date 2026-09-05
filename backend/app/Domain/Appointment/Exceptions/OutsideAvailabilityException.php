<?php

namespace App\Domain\Appointment\Exceptions;

use Exception;

class OutsideAvailabilityException extends Exception
{
    public function __construct()
    {
        parent::__construct(
            'This time is outside the practitioner\'s registered availability window.'
        );
    }
}
