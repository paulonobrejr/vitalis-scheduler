<?php

namespace App\Domain\Appointment\Concerns;

use Illuminate\Database\QueryException;

/**
 * Postgres SQLSTATEs for exclusion_violation (EXCLUDE constraint) and
 * unique_violation - both mean "another record already occupies this
 * interval", they only differ by which type of constraint detected it. Used
 * as the final arbiter under real concurrency, when the optimistic check
 * done before the INSERT/UPDATE missed the conflict (two transactions
 * running at the same time).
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
