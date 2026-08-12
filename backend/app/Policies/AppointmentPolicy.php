<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $user->isReception() || $appointment->practitioner_id === $user->practitioner_id;
    }

    public function create(User $user): bool
    {
        return $user->isReception();
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $user->isReception() || $appointment->practitioner_id === $user->practitioner_id;
    }
}
