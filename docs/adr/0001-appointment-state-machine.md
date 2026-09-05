# ADR 0001 — Appointment state machine

## Status
Accepted

## Context

The appointment lifecycle (Scheduled → Confirmed → In Progress → Completed, with
possible detours to Cancelled, No-Show and Rescheduled) needs to prevent invalid
transitions, let each transition apply its own rules (cancellation reason, creating a
new appointment on reschedule, etc.) and keep an audit trail without relying on manual
discipline in every endpoint.

## Decision

Three pieces, no external dependency (`spatie/laravel-model-states` was considered and
dropped for adding an abstraction layer disproportionate to the project's size):

1. **`AppointmentStatus`** (native PHP backed enum): single source of truth for valid
   transitions, via `AppointmentStatus::transitionsTo()`.
2. **One Action per transition** (`ConfirmAppointmentAction`, `CancelAppointmentAction`,
   etc, in `app/Domain/Appointment/Actions`): locks the appointment, validates the
   transition against the enum (via `TransitionAction`), applies the transition-specific
   rules and saves.
3. **`AppointmentObserver`**: writes the audit history entry by comparing the original
   status with the new one, on Eloquent's `created`/`updated` events — no Action needs
   to remember to record history manually.

## Consequences

**Positive**
- Each Action is a small, independently testable unit (see
  `tests/Feature/AppointmentTransitionTest.php`).
- Adding a transition means touching `transitionsTo()` and creating a new Action;
  history and notifications already work through composition.
- An invalid transition becomes an `InvalidTransitionException` with a plain-language
  message, no technical jargon.

**Trade-offs**
- No declarative state entry/exit hooks (`onEnter`/`onExit`) — if the number of side
  effects per transition grows a lot, the custom solution may call for more structure.
- Transitions live in code, not in a configuration table — changing the flow requires a
  deploy.
