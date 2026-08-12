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

    // Recepcao administra o cadastro e ve qualquer paciente; profissional so
    // pode ver o registro de um paciente com quem tem (ou teve) consulta -
    // fecha a lacuna de acesso documentada no ADR 0004.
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
