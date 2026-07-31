<?php

namespace App\Domain\User;

/**
 * Papeis simples para sustentar o controle de acesso exigido pela LGPD:
 * a recepcao enxerga tudo (precisa, para operar a agenda da clinica);
 * o profissional so enxerga as proprias consultas, com dados do paciente
 * minimizados.
 */
enum UserRole: string
{
    case Reception = 'reception';
    case Practitioner = 'practitioner';
}
