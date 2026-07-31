<?php

namespace App\Domain\Appointment;

enum CancellationInitiator: string
{
    case Patient = 'patient';
    case Clinic = 'clinic';
}
