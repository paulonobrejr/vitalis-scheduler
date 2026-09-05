# Vitalis Scheduler

Appointment scheduling module for a fictional healthtech — REST API in
PHP/Laravel and a Vue 3 frontend, built as a personal project to showcase
production-oriented engineering practices. Registers patients and
practitioners, schedules appointments and moves each one through its
lifecycle (Scheduled → Confirmed → In Progress → Completed, with detours to
Cancelled, No-Show and Rescheduled), enforcing business rules around
schedule conflicts, cancellation notice periods and reschedule
traceability.

![Demo: login, scheduling, confirmation, cancellation and the practitioner's restricted view](docs/demo.gif)

> The name "Vitalis" is fictional, invented for this project.

## Table of contents

- [Getting started](#getting-started)
- [Demo accounts](#demo-accounts)
- [Architecture](#architecture)
- [Priority architectural characteristics](#priority-architectural-characteristics)
- [Business rules and where to find them](#business-rules-and-where-to-find-them)
- [Challenges addressed](#challenges-addressed)
- [Tests](#tests)
- [Features](#features)
- [Demo](#demo)

## Getting started

### Option 1 — Docker (recommended)

Prerequisites: Docker Desktop.

```bash
git clone <repository-url> vitalis-scheduler
cd vitalis-scheduler
cp backend/.env.example backend/.env
docker compose up -d --build
```

This spins up 7 services: `app` (PHP-FPM), `nginx` (port 8000), `pgsql` (Postgres,
external port **5433** to avoid colliding with a local install on 5432),
`redis`, `queue` (queue worker), `mailpit` (email capture, UI at
`http://localhost:8025`) and `frontend` (Vite dev server, port 5173).

The `app` container runs migrations and the demo seed automatically on the
first startup (the seed is idempotent — restarting the container doesn't
duplicate data).

- API: http://localhost:8000/api
- Frontend: http://localhost:5173
- Test mailbox (Mailpit): http://localhost:8025

To run the automated tests (see [Tests](#tests)):

```bash
docker compose exec app php artisan test
```

### Option 2 — Native environment (no Docker)

Prerequisites: PHP 8.2+, Composer, Node 20+, local PostgreSQL.

```bash
cd backend
cp .env.example .env
# edit DB_HOST, REDIS_HOST and MAIL_HOST in .env to 127.0.0.1
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve

# in another terminal, to process queued notifications:
php artisan queue:work

# in another terminal:
cd frontend
npm install
npm run dev
```

## Demo accounts

| Role | Email | Password |
|---|---|---|
| Reception (full access) | `reception@vitalis.example` | `password` |
| Practitioner (restricted to their own schedule) | `practitioner@vitalis.example` | `password` |

Logged in as reception, the "Directory" button in the top bar leads to
`/directory`, where you can register new patients and practitioners through
the interface (previously only possible via API/seed).

## Architecture

```
vitalis-scheduler/
├── backend/        Laravel 13 (PHP 8.4) — REST API
│   ├── app/Domain/         business rules (Actions, Enums, domain exceptions)
│   ├── app/Http/           controllers, form requests, resources (HTTP layer)
│   ├── app/Models/         Eloquent models
│   ├── app/Observers/      automatic audit trail
│   ├── app/Policies/       authorization (who can see/move what)
│   └── tests/              Pest — Feature and Concurrency
├── frontend/       Vue 3 + Composition API + TypeScript + Pinia + Vite
├── docs/adr/       Architecture Decision Records
└── docker-compose.yml
```

The scheduling domain lives in `app/Domain/Appointment`: an enum
(`AppointmentStatus`) holds the valid transitions, and each transition is a
dedicated `Action` (`ConfirmAppointmentAction`, `CancelAppointmentAction`, etc)
that locks the appointment, validates the transition, applies that specific
step's rules and dispatches a notification. See [ADR 0001](docs/adr/0001-appointment-state-machine.md).

## Priority architectural characteristics

Given the domain (health data, schedule conflicts under concurrency,
mandatory audit trail), the three prioritized characteristics were:

1. **Reliability** — schedule conflicts are resolved with defense in depth
   (pessimistic lock + database exclusion constraint, sensitive to real time
   overlap), proven by a test that fires two real processes confirming the
   same time slot simultaneously ([ADR 0002](docs/adr/0002-schedule-conflict-concurrency.md),
   [ADR 0005](docs/adr/0005-exclusion-constraint-time-overlap.md)).
   Notifications run on a queue with retries, and are never fired before the
   transaction commits.
2. **Security** — real authentication (Sanctum), role-based authorization
   (Policies), minimization of sensitive data in the API (CPF masked for
   anyone who doesn't need to see it in full) ([ADR 0004](docs/adr/0004-authentication-and-data-minimization-lgpd.md))
   and CPF encryption at rest in the database, with a blind index to keep
   uniqueness and lookup working ([ADR 0006](docs/adr/0006-cpf-encryption-at-rest.md)).
3. **Maintainability** — business rules isolated in domain Actions,
   independent of the HTTP framework; the notification dependency sits behind
   an interface, swappable without touching the scheduling rules
   ([ADR 0003](docs/adr/0003-notification-isolation.md)); status history is
   recorded automatically by an Observer, not manually in each endpoint.

Performance and scalability were deliberately treated as secondary in the
code (expected volume is low) but are discussed in
["Challenges addressed"](#challenges-addressed) below, since it's worth
reflecting on for any real system.

## Business rules and where to find them

| Rule | Where it's implemented |
|---|---|
| Schedule conflict under concurrency, including partial time overlap | `ConfirmAppointmentAction` + exclusion constraint in the `appointments` migration — [ADR 0002](docs/adr/0002-schedule-conflict-concurrency.md) and [ADR 0005](docs/adr/0005-exclusion-constraint-time-overlap.md) |
| Practitioner availability window | `Practitioner::hasAvailabilityFor()`, used in `ScheduleAppointmentAction` and `RescheduleAppointmentAction` |
| Cancellation notice period (limit: **24h**, see rationale below) | `Appointment::isLateCancellation()` |
| Rescheduling preserves history | `RescheduleAppointmentAction` creates a new appointment with `rescheduled_from_id` pointing to the original, which becomes `Rescheduled` (final state) instead of being overwritten |
| Sensitive data minimization and encryption at rest | `PatientResource`, `AppointmentPolicy`, `PatientPolicy`, `encrypted` cast + `cpf_hash` on `Patient` — [ADR 0004](docs/adr/0004-authentication-and-data-minimization-lgpd.md) and [ADR 0006](docs/adr/0006-cpf-encryption-at-rest.md) |
| Final states are terminal | `AppointmentStatus::transitionsTo()` returns an empty array for the 4 final states |

**Why a 24-hour notice period?** It's a common window in clinics to be able
to reallocate the freed-up slot to another patient on a waiting list. The
value is configurable via `APPOINTMENT_CANCELLATION_NOTICE_HOURS`
(`config/appointments.php`) without requiring a code change.

## Challenges addressed

- **User with low technical familiarity**: business rule errors (invalid
  transition, schedule conflict, outside the availability window) become
  domain exceptions with plain-language messages, no jargon
  (`InvalidTransitionException`, `ScheduleConflictException`,
  `OutsideAvailabilityException`), shown as a toast in the frontend.
- **Usability — "Cancelled" vs. "No-Show"**: each status has its own color,
  icon and label (doesn't rely on color alone, for accessibility).
  "Cancelled" shows who cancelled and the reason; "No-Show" uses a distinct
  warning icon. See `useStatusPresentation.ts` in the frontend.
- **Notification service unavailability**: discussed and solved via a queue
  — see [ADR 0003](docs/adr/0003-notification-isolation.md).
- **Two concurrent requests confirming the same time slot**: discussed and
  solved — see [ADR 0002](docs/adr/0002-schedule-conflict-concurrency.md).
- **50x higher daily appointment volume**: partially addressed — (1) the
  `queue` worker already runs isolated from the web process, so notification
  queues scale horizontally by adding more workers; (2)
  `AppointmentController::index` now paginates for real (see the business
  rules table above), with a `per_page` cap to prevent abuse; still missing
  are additional indexes on `scheduled_at`/`status` beyond the two already
  used for the schedule conflict; (3) schedule reads (far more frequent than
  status-transition writes) would benefit from short-lived per-
  practitioner/day caching, invalidated in the transition Actions — not
  implemented.

## Tests

Pest, covering the minimum required (status transitions and schedule
conflicts) and beyond:

```bash
docker compose exec app php artisan test
```

- `tests/Feature/AppointmentTransitionTest.php` — every valid and invalid
  transition of the lifecycle, cancellation with/without notice,
  rescheduling.
- `tests/Feature/AppointmentScheduleConflictTest.php` — confirming an
  appointment that partially overlaps another already-confirmed one (
  different times, same window) raises a conflict; consecutive appointments
  with no overlap confirm normally.
- `tests/Concurrency/AppointmentConcurrencyTest.php` — two real PHP
  processes confirming the same time slot simultaneously; runs in a separate
  suite because it uses `DatabaseTruncation` instead of `RefreshDatabase`
  (needed so the data is visible to the child processes — see the comment in
  the file).
- `tests/Feature/PatientDataExposureTest.php` — CPF minimization by role,
  blocking registration by anyone who isn't reception, rejection of
  unauthenticated requests, CPF stored encrypted in the database (not plain
  text) and uniqueness guaranteed even with non-deterministic ciphertext.
- `tests/Feature/AppointmentAuthorizationTest.php` — a practitioner only
  sees and moves their own schedule.
- `tests/Feature/AppointmentNotificationTest.php` — the right notification
  is queued on the relevant transitions.
- `tests/Feature/AppointmentPaginationTest.php` — appointment listing
  paginated by default, `per_page` cap, comma-separated multi-status filter.

## Features

- **Full appointment lifecycle** — Scheduled → Confirmed → In Progress →
  Completed, with detours to Cancelled, No-Show and Rescheduled, and
  transition history recorded automatically by an Observer.
- **Schedule conflict prevention under real concurrency**, including partial
  overlap between appointments of different durations, arbitrated by a
  database exclusion constraint — see [ADR 0002](docs/adr/0002-schedule-conflict-concurrency.md)
  and [ADR 0005](docs/adr/0005-exclusion-constraint-time-overlap.md).
- **Patient and practitioner registration through the interface**
  (`/directory`), with configurable weekly availability per practitioner.
- **Role-based authentication and authorization** (reception /
  practitioner), with practitioners restricted to their own schedule.
- **Sensitive data minimization in the API and CPF encryption at rest**,
  with a blind index to keep uniqueness and lookup working — see
  [ADR 0004](docs/adr/0004-authentication-and-data-minimization-lgpd.md) and
  [ADR 0006](docs/adr/0006-cpf-encryption-at-rest.md).
- **Asynchronous queued notifications, with retries**, never fired before
  the transaction commits — see [ADR 0003](docs/adr/0003-notification-isolation.md).
- **Paginated appointment listing**, with filters by status, practitioner
  and date.
- **Automated test coverage** (Pest), including a concurrency test with real
  PHP processes.

## Demo

Demo GIF: [`docs/demo.gif`](docs/demo.gif) (also embedded at the top of
this README) — covers login, scheduling, confirmation, cancellation with a
reason, visual differentiation in the history ("Cancelled" vs. "No-Show" vs.
"Rescheduled") and the practitioner's restricted view (only their own
schedule). Detailed script, in case you want to re-record with more
scenarios, in [`docs/DEMO_SCRIPT.md`](docs/DEMO_SCRIPT.md).

Deploy: full guide in [`docs/DEPLOY.md`](docs/DEPLOY.md) (Railway + Vercel).
