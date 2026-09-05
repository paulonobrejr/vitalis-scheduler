<?php

use App\Domain\Appointment\Actions\CancelAppointmentAction;
use App\Domain\Appointment\Actions\CompleteAppointmentAction;
use App\Domain\Appointment\Actions\ConfirmAppointmentAction;
use App\Domain\Appointment\Actions\MarkNoShowAction;
use App\Domain\Appointment\Actions\RescheduleAppointmentAction;
use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\Appointment\Actions\StartAppointmentAction;
use App\Domain\Appointment\AppointmentStatus;
use App\Domain\Appointment\CancellationInitiator;
use App\Domain\Appointment\Exceptions\DuplicatePatientAppointmentException;
use App\Domain\Appointment\Exceptions\InvalidTransitionException;
use App\Domain\Appointment\Exceptions\OutsideAvailabilityException;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\User;
use Carbon\Carbon;

function aWeekdaySlot(int $hour = 10): Carbon
{
    return Carbon::now()->next(Carbon::TUESDAY)->setTime($hour, 0);
}

function aPractitionerWithAvailability(): Practitioner
{
    return Practitioner::factory()->withWeekdayAvailability()->create();
}

test('scheduling an appointment within the availability window succeeds and starts as scheduled', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();

    $appointment = (new ScheduleAppointmentAction)->execute(
        $patient->id,
        $practitioner->id,
        aWeekdaySlot(),
    );

    expect($appointment->status)->toBe(AppointmentStatus::Scheduled)
        ->and($appointment->statusHistories()->count())->toBe(1)
        ->and($appointment->statusHistories()->first()->to_status)->toBe(AppointmentStatus::Scheduled);
});

test('scheduling outside the practitioner\'s availability window fails', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();

    (new ScheduleAppointmentAction)->execute(
        $patient->id,
        $practitioner->id,
        aWeekdaySlot(hour: 22), // outside the 8am-6pm window
    );
})->throws(OutsideAvailabilityException::class);

test('confirming a scheduled appointment succeeds and records the history', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();
    $appointment = (new ScheduleAppointmentAction)->execute($patient->id, $practitioner->id, aWeekdaySlot());

    $confirmed = app(ConfirmAppointmentAction::class)->execute($appointment->id);

    expect($confirmed->status)->toBe(AppointmentStatus::Confirmed);

    $lastHistory = $confirmed->statusHistories()->first();
    expect($lastHistory->from_status)->toBe(AppointmentStatus::Scheduled)
        ->and($lastHistory->to_status)->toBe(AppointmentStatus::Confirmed);
});

test('full cycle: scheduled -> confirmed -> in progress -> completed', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();
    $appointment = (new ScheduleAppointmentAction)->execute($patient->id, $practitioner->id, aWeekdaySlot());

    app(ConfirmAppointmentAction::class)->execute($appointment->id);
    (new StartAppointmentAction)->execute($appointment->id);
    $completed = (new CompleteAppointmentAction)->execute($appointment->id);

    expect($completed->status)->toBe(AppointmentStatus::Completed)
        ->and($completed->statusHistories()->count())->toBe(4);
});

test('it is not possible to jump directly from scheduled to in progress', function () {
    $appointment = Appointment::factory()->create(['status' => AppointmentStatus::Scheduled]);

    (new StartAppointmentAction)->execute($appointment->id);
})->throws(InvalidTransitionException::class);

test('final states do not accept any new transition', function () {
    $appointment = Appointment::factory()->completed()->create();

    app(ConfirmAppointmentAction::class)->execute($appointment->id);
})->throws(InvalidTransitionException::class);

test('cancelling records the initiator and reason', function () {
    $appointment = Appointment::factory()->confirmed()->create();

    $cancelled = app(CancelAppointmentAction::class)->execute(
        $appointment->id,
        CancellationInitiator::Patient,
        'Personal emergency.',
    );

    expect($cancelled->status)->toBe(AppointmentStatus::Cancelled)
        ->and($cancelled->cancellation_initiator)->toBe(CancellationInitiator::Patient)
        ->and($cancelled->cancellation_reason)->toBe('Personal emergency.')
        ->and($cancelled->cancelled_at)->not->toBeNull();
});

test('cancelling with less than 24h notice is flagged as last minute', function () {
    $appointment = Appointment::factory()->confirmed()->create([
        'scheduled_at' => now()->addHours(3),
    ]);

    $cancelled = app(CancelAppointmentAction::class)->execute(
        $appointment->id,
        CancellationInitiator::Clinic,
        'Practitioner unavailable.',
    );

    expect($cancelled->isLateCancellation())->toBeTrue();
});

test('cancelling with more than 24h notice is not last minute', function () {
    $appointment = Appointment::factory()->confirmed()->create([
        'scheduled_at' => now()->addDays(5),
    ]);

    $cancelled = app(CancelAppointmentAction::class)->execute(
        $appointment->id,
        CancellationInitiator::Clinic,
        'Schedule reorganization.',
    );

    expect($cancelled->isLateCancellation())->toBeFalse();
});

test('marking no-show is only allowed from confirmed', function () {
    $appointment = Appointment::factory()->confirmed()->create();

    $result = (new MarkNoShowAction)->execute($appointment->id);

    expect($result->status)->toBe(AppointmentStatus::NoShow);
});

test('rescheduling preserves the original record and links the new appointment', function () {
    $practitioner = aPractitionerWithAvailability();
    $original = Appointment::factory()->confirmed()->create([
        'practitioner_id' => $practitioner->id,
        'scheduled_at' => aWeekdaySlot(9),
    ]);

    $newAppointment = app(RescheduleAppointmentAction::class)->execute(
        $original->id,
        aWeekdaySlot(15),
    );

    $original->refresh();

    expect($original->status)->toBe(AppointmentStatus::Rescheduled)
        ->and($newAppointment->status)->toBe(AppointmentStatus::Scheduled)
        ->and($newAppointment->rescheduled_from_id)->toBe($original->id)
        ->and($original->rescheduledTo->id)->toBe($newAppointment->id);
});

test('rescheduled_to_id shows up in the rescheduled appointment listing, not just when fetched by id', function () {
    $user = User::factory()->create();
    $practitioner = aPractitionerWithAvailability();
    $original = Appointment::factory()->confirmed()->create([
        'practitioner_id' => $practitioner->id,
        'scheduled_at' => aWeekdaySlot(9),
    ]);

    $newAppointment = app(RescheduleAppointmentAction::class)->execute($original->id, aWeekdaySlot(15));

    $response = $this->actingAs($user)->getJson('/api/appointments?status=rescheduled');

    $response->assertOk();
    expect($response->json('data.0.rescheduled_to_id'))->toBe($newAppointment->id);
});

test('the same patient cannot schedule the same practitioner/time twice', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();

    (new ScheduleAppointmentAction)->execute($patient->id, $practitioner->id, aWeekdaySlot());

    (new ScheduleAppointmentAction)->execute($patient->id, $practitioner->id, aWeekdaySlot());
})->throws(DuplicatePatientAppointmentException::class);

test('different patients can still schedule the same practitioner/time (legitimate concurrency)', function () {
    $practitioner = aPractitionerWithAvailability();
    $slot = aWeekdaySlot();

    $first = (new ScheduleAppointmentAction)->execute(Patient::factory()->create()->id, $practitioner->id, $slot);
    $second = (new ScheduleAppointmentAction)->execute(Patient::factory()->create()->id, $practitioner->id, $slot);

    expect($first->status)->toBe(AppointmentStatus::Scheduled)
        ->and($second->status)->toBe(AppointmentStatus::Scheduled)
        ->and($first->id)->not->toBe($second->id);
});

test('rescheduling to a time that collides with another active appointment of the same patient is blocked', function () {
    $practitioner = aPractitionerWithAvailability();
    $patient = Patient::factory()->create();

    $toReschedule = Appointment::factory()->confirmed()->create([
        'patient_id' => $patient->id,
        'practitioner_id' => $practitioner->id,
        'scheduled_at' => aWeekdaySlot(9),
    ]);

    Appointment::factory()->create([
        'patient_id' => $patient->id,
        'practitioner_id' => $practitioner->id,
        'scheduled_at' => aWeekdaySlot(15),
    ]);

    app(RescheduleAppointmentAction::class)->execute($toReschedule->id, aWeekdaySlot(15));
})->throws(DuplicatePatientAppointmentException::class);
