<?php

namespace App\Domain\Appointment\Concerns;

use Illuminate\Database\QueryException;

/**
 * SQLSTATE do Postgres para exclusion_violation (constraint EXCLUDE) e
 * unique_violation - ambos significam "outro registro já ocupa esse
 * intervalo", só mudam pelo tipo de constraint que os detectou. Usado como
 * árbitro final sob concorrência real, quando a checagem otimista feita
 * antes do INSERT/UPDATE não pegou o conflito (duas transações correndo ao
 * mesmo tempo).
 */
trait DetectsDatabaseConflicts
{
    private const CONFLICT_SQLSTATES = ['23P01', '23505'];

    protected function isConflictViolation(QueryException $e): bool
    {
        $sqlState = $e->errorInfo[0] ?? $e->getCode();

        return in_array($sqlState, self::CONFLICT_SQLSTATES, true);
    }
}
