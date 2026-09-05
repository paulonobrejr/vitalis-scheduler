# ADR 0005 — Exclusion constraint for real time overlap

## Status
Accepted — replaces the database strategy described in [ADR 0002](0002-schedule-conflict-concurrency.md), whose trade-off ("appointments with different durations that partially overlap are not caught by the unique index") is resolved by this decision.

## Context

ADR 0002 established defense in depth against schedule conflicts under concurrency:
optimistic check with `lockForUpdate()` + partial unique index in Postgres as the final
arbiter. That unique index, however, only compared `(practitioner_id, scheduled_at)` —
i.e. it only caught two confirmed appointments with the **exact same start instant**.

That let a real case slip through: a 45-minute appointment at 10:00 (10:00–10:45) and
another 30-minute one at 10:20 (10:20–10:50) have different `scheduled_at` values, but
overlap for 25 minutes. The unique index saw no conflict between them.

## Decision

Replace the unique index with a **Postgres exclusion constraint**, using the
`btree_gist` extension to combine, in a single GiST index, equality on
`practitioner_id` (integer type) with interval overlap (`&&`) over each appointment's
actual time range:

```sql
CREATE EXTENSION IF NOT EXISTS btree_gist;

ALTER TABLE appointments
ADD CONSTRAINT appointments_practitioner_active_slot_excl
EXCLUDE USING gist (
    practitioner_id WITH =,
    tsrange(scheduled_at, scheduled_at + (duration_minutes * interval '1 minute'), '[)') WITH &&
)
WHERE (status IN ('confirmed', 'in_progress'));
```

The range is built as `[)` (closed at the start, open at the end) on purpose: two
consecutive appointments (10:00–10:30 and 10:30–11:00) should not be considered
overlapping.

The optimistic check in `ConfirmAppointmentAction` (the first layer, with
`lockForUpdate()`) changes from an equality comparison (`scheduled_at = ?`) to the same
interval overlap logic used by the constraint: `start1 < end2 AND start2 < end1`. The
`catch` around `save()` now catches `\Illuminate\Database\QueryException` (instead of
just `UniqueConstraintViolationException`) and inspects the SQLSTATE returned by
Postgres — `23P01` (`exclusion_violation`, the specific code for `EXCLUDE` constraints)
or `23505` (`unique_violation`, kept as a safeguard in case some unique constraint still
exists elsewhere) — before translating it to `ScheduleConflictException`. Any other
database error is re-thrown untranslated.

## Alternatives considered

- **Keep the unique index and move the overlap check to the application only**: would
  lose the "the database is the final arbiter" guarantee that ADR 0002 values — a
  future bug in the optimistic check could once again produce two overlapping confirmed
  appointments.
- **Generated column storing the range (materialized `tsrange`) instead of an inline
  expression in the constraint**: would add a redundant column (derivable from
  `scheduled_at` + `duration_minutes`) just to simplify reading the migration's SQL; the
  inline expression avoids that duplicated data at the cost of a slightly denser line of
  SQL.

## Consequences

**Positive**
- Covers the real case of partial overlap between appointments of different durations,
  not just the same start time.
- Remains a database-level guarantee, not just an application one — same robustness as
  the original strategy.
- The real concurrency test (`tests/Concurrency/AppointmentConcurrencyTest.php`) remains
  valid unchanged, because two appointments at the exact same `scheduled_at` also
  overlap under the new model.

**Trade-offs**
- Requires the `btree_gist` extension enabled in Postgres (`CREATE EXTENSION IF NOT
  EXISTS`, included in the migration itself — the official `postgres:16-alpine` image
  used in `docker-compose.yml` already ships the compiled contrib modules, so no
  additional package is needed).
- The SQLSTATE for an exclusion constraint violation (`23P01`) differs from a unique
  constraint's (`23505`); the error-handling code in `ConfirmAppointmentAction` had to
  start inspecting the SQLSTATE directly instead of relying solely on the exception type
  Laravel throws automatically (which today only maps unique constraint violations).
- **Discovered by running `tests/Concurrency/AppointmentConcurrencyTest.php` repeatedly
  against real Postgres**: an exclusion constraint via GiST is more prone to deadlocks
  between two concurrent transactions than a plain unique index (the overlap check in
  the GiST index can make the two transactions lock each other out - SQLSTATE `40P01`,
  "deadlock detected"). Postgres resolves this by picking one of the two as the
  "victim" and aborting it. Mitigated by passing `3` attempts to `DB::transaction()` in
  `ConfirmAppointmentAction` — Laravel's concurrency error detector
  (`Illuminate\Database\ConcurrencyErrorDetector`) already recognizes Postgres's
  "deadlock detected" message and automatically retries the closure; on retry, the
  winning appointment is already visible as confirmed, and the optimistic check reports
  the conflict through the normal path.
