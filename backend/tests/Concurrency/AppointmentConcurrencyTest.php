<?php

use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\Appointment\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Practitioner;
use Illuminate\Support\Facades\Process;

/**
 * Reproduces two genuinely simultaneous confirmation requests (two PHP
 * processes, two distinct database connections) trying to confirm two
 * different "Scheduled" appointments for the same practitioner and time.
 * Exactly one must win - the other must receive the schedule conflict error.
 * See docs/adr/0002-schedule-conflict-concurrency.md.
 */
test('only one of two simultaneous confirmations for the same time wins', function () {
    $practitioner = Practitioner::factory()->withWeekdayAvailability()->create();
    $slot = Carbon\Carbon::now()->next(Carbon\Carbon::TUESDAY)->setTime(10, 0);

    $scheduler = new ScheduleAppointmentAction;
    $first = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot);
    $second = $scheduler->execute(Patient::factory()->create()->id, $practitioner->id, $slot);

    $command = fn (int $id) => [
        'php', 'artisan', 'appointments:confirm-cli', (string) $id,
    ];

    // Starts both processes before waiting on either of them, so their
    // database transactions genuinely overlap in time.
    $processes = [
        Process::path(base_path())->timeout(30)->start($command($first->id)),
        Process::path(base_path())->timeout(30)->start($command($second->id)),
    ];

    $results = array_map(fn ($p) => $p->wait(), $processes);

    $outputs = array_map(fn ($result) => trim($result->output()), $results);

    expect($outputs)->toContain('CONFIRMED')
        ->and($outputs)->toContain('CONFLICT');

    $statuses = Appointment::query()
        ->whereKey([$first->id, $second->id])
        ->pluck('status');

    expect($statuses->filter(fn (AppointmentStatus $s) => $s === AppointmentStatus::Confirmed))->toHaveCount(1)
        ->and($statuses->filter(fn (AppointmentStatus $s) => $s === AppointmentStatus::Scheduled))->toHaveCount(1);
});

/**
 * Same scenario, but for the duplicate-booking gap: two genuinely
 * simultaneous scheduling requests (two PHP processes) for the SAME
 * patient, SAME practitioner and SAME time. Exactly one must win - the
 * other must receive the duplicate error, never both succeeding.
 */
test('only one of two simultaneous bookings for the same patient/time wins', function () {
    $practitioner = Practitioner::factory()->withWeekdayAvailability()->create();
    $patient = Patient::factory()->create();
    $slot = Carbon\Carbon::now()->next(Carbon\Carbon::TUESDAY)->setTime(11, 0);

    $command = fn () => [
        'php', 'artisan', 'appointments:schedule-cli',
        (string) $patient->id, (string) $practitioner->id, $slot->toIso8601String(),
    ];

    $processes = [
        Process::path(base_path())->timeout(30)->start($command()),
        Process::path(base_path())->timeout(30)->start($command()),
    ];

    $results = array_map(fn ($p) => $p->wait(), $processes);

    $outputs = array_map(fn ($result) => trim($result->output()), $results);

    expect($outputs)->toContain('SCHEDULED')
        ->and($outputs)->toContain('CONFLICT');

    $count = Appointment::query()
        ->where('patient_id', $patient->id)
        ->where('practitioner_id', $practitioner->id)
        ->count();

    expect($count)->toBe(1);
});
