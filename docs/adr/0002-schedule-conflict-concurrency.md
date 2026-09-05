# ADR 0002 — Schedule conflict concurrency

## Status
Accepted — **updated by [ADR 0005](0005-exclusion-constraint-time-overlap.md)**, which replaces the partial unique index described below with an exclusion constraint, resolving the partial-overlap trade-off listed in "Consequences" of this ADR. The rest of the strategy (optimistic check with `lockForUpdate()` + final arbiter in the database) remains valid.

## Context

Core rule: a practitioner cannot have two overlapping confirmed appointments at the
same time, even when two requests try to confirm the same time slot almost
simultaneously.

Multiple "Scheduled" appointments can coexist for the same time/practitioner
(concurrent requests not yet confirmed); the conflict is only arbitrated at
**confirmation** time. A naive check (`SELECT` to see if a conflict already exists,
then `UPDATE` if not) has a classic race: two requests can both read "no conflict" at
the same time and both confirm.

## Decision

Two layers in `ConfirmAppointmentAction`:

1. **Pessimistic lock** (`lockForUpdate()`): inside a `DB::transaction`, the appointment
   being confirmed is locked, and a second query checks — also with
   `lockForUpdate()` — whether another `confirmed`/`in_progress` appointment already
   exists for the same practitioner and time.
2. **Partial unique index in Postgres as final arbiter**:
   ```sql
   CREATE UNIQUE INDEX appointments_practitioner_active_slot_unique
   ON appointments (practitioner_id, scheduled_at)
   WHERE status IN ('confirmed', 'in_progress')
   ```
   Covers the case where no confirmed row exists yet when the two concurrent
   transactions read the state (both still `scheduled`) — `lockForUpdate()` has nothing
   to lock, and both pass the check without seeing a conflict. The unique constraint
   guarantees only one of the two final `UPDATE`s is accepted; the other raises a
   `UniqueConstraintViolationException`, translated to `ScheduleConflictException`
   (HTTP 409).

This second case is covered by `tests/Concurrency/AppointmentConcurrencyTest.php`,
which spawns two separate PHP processes (each with its own database connection)
confirming the same time slot simultaneously — it runs in a separate suite
(`DatabaseTruncation` instead of `RefreshDatabase`) so the data is visible to the child
processes.

## Consequences

**Positive**
- Correctness doesn't rely on application code alone — even a future bug in the
  optimistic check would not allow two conflicting confirmations, because the database
  would reject the second one at the index level.
- Concurrency test with real processes, not just assumed.

**Trade-offs**
- ~~The solution assumes fixed-duration slots aligned to a time grid; two appointments
  with different durations that partially overlap, but with different `scheduled_at`
  values, are not caught by the unique index.~~ Resolved by
  [ADR 0005](0005-exclusion-constraint-time-overlap.md), which replaces the unique
  index with an exclusion constraint sensitive to each appointment's actual time range.
- `lockForUpdate()` keeps the transaction longer under high contention — acceptable at
  the expected volume, but would be worth revisiting with many simultaneous
  confirmations for the same practitioner.
