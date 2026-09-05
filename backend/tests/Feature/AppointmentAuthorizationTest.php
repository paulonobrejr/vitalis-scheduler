<?php

use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\User;
use Carbon\Carbon;

test('practitioner only sees their own appointments in the listing', function () {
    $practitionerA = Practitioner::factory()->withWeekdayAvailability()->create();
    $practitionerB = Practitioner::factory()->withWeekdayAvailability()->create();
    $userA = User::factory()->practitionerUser($practitionerA)->create();

    $slot = Carbon::now()->next(Carbon::TUESDAY)->setTime(10, 0);
    $schedule = new ScheduleAppointmentAction;
    $schedule->execute(Patient::factory()->create()->id, $practitionerA->id, $slot);
    $schedule->execute(Patient::factory()->create()->id, $practitionerB->id, $slot->copy()->addHour());

    $response = $this->actingAs($userA)->getJson('/api/appointments');

    $response->assertOk();
    expect($response->json('data'))->toHaveCount(1);
    expect($response->json('data.0.practitioner.id'))->toBe($practitionerA->id);
});

test('practitioner cannot move another practitioner\'s appointment', function () {
    $practitionerA = Practitioner::factory()->withWeekdayAvailability()->create();
    $practitionerB = Practitioner::factory()->withWeekdayAvailability()->create();
    $userA = User::factory()->practitionerUser($practitionerA)->create();

    $slot = Carbon::now()->next(Carbon::TUESDAY)->setTime(10, 0);
    $appointment = (new ScheduleAppointmentAction)->execute(Patient::factory()->create()->id, $practitionerB->id, $slot);

    $response = $this->actingAs($userA)->postJson("/api/appointments/{$appointment->id}/confirm");

    $response->assertForbidden();
});
