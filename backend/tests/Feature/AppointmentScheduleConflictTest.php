<?php

use App\Domain\Appointment\Actions\ConfirmAppointmentAction;
use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\Appointment\Exceptions\ScheduleConflictException;
use App\Models\Patient;

/**
 * Proves that the exclusion constraint (docs/adr/0005) covers real time
 * overlap, not just the exact same scheduled_at - the limitation ADR 0002
 * documented as known.
 */
test('confirming an appointment that partially overlaps another already-confirmed one raises a conflict', function () {
    $practitioner = aPractitionerWithAvailability();
    $scheduler = new ScheduleAppointmentAction();
    $confirmer = new ConfirmAppointmentAction(app(\App\Domain\Notification\Contracts\AppointmentNotifier::class));

    $slot = aWeekdaySlot(10);

    $first = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot, 30);
    $confirmer->execute($first->id);

    // Starts 15 minutes after the first one (10:15), but still within the
    // already-confirmed 10:00-10:30 window.
    $second = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot->copy()->addMinutes(15), 30);

    expect(fn () => $confirmer->execute($second->id))
        ->toThrow(ScheduleConflictException::class);
});

test('confirming two consecutive appointments without overlap works normally', function () {
    $practitioner = aPractitionerWithAvailability();
    $scheduler = new ScheduleAppointmentAction();
    $confirmer = new ConfirmAppointmentAction(app(\App\Domain\Notification\Contracts\AppointmentNotifier::class));

    $slot = aWeekdaySlot(10);

    $first = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot, 30);
    $second = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot->copy()->addMinutes(30), 30);

    $confirmer->execute($first->id);
    $confirmedSecond = $confirmer->execute($second->id);

    expect($confirmedSecond->status)->toBe(\App\Domain\Appointment\AppointmentStatus::Confirmed);
});
