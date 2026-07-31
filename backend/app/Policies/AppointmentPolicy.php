<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

/**
 * A recepcao enxerga e movimenta qualquer consulta - precisa disso para
 * operar a agenda da clinica como um todo. O profissional so enxerga e
 * movimenta as proprias consultas (minimizacao de acesso exigida pela
 * LGPD: cada profissional so deve ver dados de pacientes com quem tem
 * uma consulta de fato).
 */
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

    /**
     * Usado para as transicoes de status (confirmar, cancelar, etc).
     */
    public function update(User $user, Appointment $appointment): bool
    {
        return $user->isReception() || $appointment->practitioner_id === $user->practitioner_id;
    }
}
