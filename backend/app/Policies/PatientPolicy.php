<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    // Reception manages the registry and can see any patient; a practitioner
    // can only see the record of a patient they have (or had) an appointment
    // with - closes the access gap documented in ADR 0004.
    public function view(User $user, Patient $patient): bool
    {
        if ($user->isReception()) {
            return true;
        }

        return $patient->appointments()->where('practitioner_id', $user->practitioner_id)->exists();
    }

    public function create(User $user): bool
    {
        return $user->isReception();
    }

    public function update(User $user, Patient $patient): bool
    {
        return $user->isReception();
    }
}
