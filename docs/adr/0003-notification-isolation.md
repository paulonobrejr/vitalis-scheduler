# ADR 0003 — Notification dependency isolation

## Status
Accepted

## Context

Whenever an appointment changes status, the patient needs to be notified. The
scheduling domain shouldn't know about the delivery channel (email today, SMS or
WhatsApp tomorrow), and a failure or slowness in the email provider must not block the
HTTP response or be part of the database transaction that already persisted the status
change.

## Decision

1. **Domain contract**: `App\Domain\Notification\Contracts\AppointmentNotifier`
   defines `notifyStatusChanged(Appointment $appointment): void`. The Actions depend
   only on this interface, injected via the constructor.
2. **Isolated implementation**: `MailAppointmentNotifier` implements the contract via
   Laravel's `Notification`. The binding lives only in `AppServiceProvider::register()`
   — swapping the channel means writing a new class and changing one line.
3. **Asynchronous via queue (Redis)**: `AppointmentStatusChangedNotification` implements
   `ShouldQueue`; sending never happens on the HTTP request thread.
4. **Fired after commit**: each Action calls `notifyStatusChanged(...)` after
   `DB::transaction(...)` returns. If the transaction fails, the notification is never
   dispatched.

If SMTP is down, the job stays in the Redis queue and retries (`tries=3`,
`backoff=30s`) — the confirmation has already been persisted and the response sent well
before that.

## Consequences

**Positive**
- Zero coupling between scheduling rules and the delivery mechanism.
- Notification channel failure is invisible to confirm/cancel/reschedule.
- Testable without real side effects: `Notification::fake()` verifies the right job was
  queued (`tests/Feature/AppointmentNotificationTest.php`).

**Trade-offs**
- A permanent channel failure (e.g. invalid SMTP credentials) only shows up in worker
  logs — there's no operational alert for "notifications silently failing".
- If Redis goes down, notifications aren't queued until it's back — acceptable since
  Redis also serves cache/session, so an outage there would already affect other parts
  of the application.
