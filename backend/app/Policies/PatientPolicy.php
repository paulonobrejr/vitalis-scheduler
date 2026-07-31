<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

/**
 * Qualquer usuario autenticado pode consultar pacientes (necessario para
 * vincular consultas), mas so a recepcao cadastra ou edita - dado pessoal
 * sensivel (LGPD art. 5o, II) tem escrita restrita a quem de fato precisa
 * administrar o cadastro. A minimizacao dos campos expostos (ex: CPF
 * mascarado) acontece no PatientResource, condicionada ao papel do usuario.
 */
class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Patient $patient): bool
    {
        return true;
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
