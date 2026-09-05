<?php

use App\Domain\Appointment\Actions\CancelAppointmentAction;
use App\Domain\Appointment\Actions\ConfirmAppointmentAction;
use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\Appointment\CancellationInitiator;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Notifications\AppointmentStatusChangedNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;

test('confirming an appointment queues the notification to the patient', function () {
    Notification::fake();

    $practitioner = Practitioner::factory()->withWeekdayAvailability()->create();
    $patient = Patient::factory()->create();
    $slot = Carbon::now()->next(Carbon::TUESDAY)->setTime(10, 0);

    $appointment = app(ScheduleAppointmentAction::class)->execute($patient->id, $practitioner->id, $slot);
    app(ConfirmAppointmentAction::class)->execute($appointment->id);

    Notification::assertSentOnDemand(
        AppointmentStatusChangedNotification::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === $patient->email,
    );
});

test('a scheduling failure does not trigger any notification', function () {
    Notification::fake();

    $practitioner = Practitioner::factory()->withWeekdayAvailability()->create();
    $patient = Patient::factory()->create();
    $appointment = app(ScheduleAppointmentAction::class)->execute(
        $patient->id,
        $practitioner->id,
        Carbon::now()->next(Carbon::TUESDAY)->setTime(10, 0),
    );

    try {
        app(CancelAppointmentAction::class)->execute(999999, CancellationInitiator::Patient, 'nonexistent');
    } catch (Throwable) {
        // expected: appointment does not exist
    }

    Notification::assertNothingSent();
});
