<?php

use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\User\UserRole;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

test('reception sees the patient\'s full cpf', function () {
    $reception = User::factory()->create(['role' => UserRole::Reception]);
    $patient = Patient::factory()->create(['cpf' => '12345678901']);

    $response = $this->actingAs($reception)->getJson("/api/patients/{$patient->id}");

    $response->assertOk()->assertJsonPath('cpf', '12345678901');
});

test('practitioner sees the masked cpf of a patient they have an appointment with', function () {
    $practitioner = Practitioner::factory()->withWeekdayAvailability()->create();
    $user = User::factory()->practitionerUser($practitioner)->create();
    $patient = Patient::factory()->create(['cpf' => '12345678901']);

    $slot = Carbon::now()->next(Carbon::TUESDAY)->setTime(10, 0);
    (new ScheduleAppointmentAction)->execute($patient->id, $practitioner->id, $slot);

    $response = $this->actingAs($user)->getJson("/api/patients/{$patient->id}");

    $response->assertOk()->assertJsonPath('cpf', '***.***.***-01');
});

test('practitioner cannot see a patient they never had an appointment with', function () {
    $practitioner = Practitioner::factory()->create();
    $user = User::factory()->practitionerUser($practitioner)->create();
    $patient = Patient::factory()->create();

    $response = $this->actingAs($user)->getJson("/api/patients/{$patient->id}");

    $response->assertForbidden();
});

test('practitioner\'s patient listing only brings those with an appointment with them', function () {
    $practitioner = Practitioner::factory()->withWeekdayAvailability()->create();
    $user = User::factory()->practitionerUser($practitioner)->create();
    $ownPatient = Patient::factory()->create();
    Patient::factory()->create(); // another practitioner's patient, never seen by this one

    $slot = Carbon::now()->next(Carbon::TUESDAY)->setTime(10, 0);
    (new ScheduleAppointmentAction)->execute($ownPatient->id, $practitioner->id, $slot);

    $response = $this->actingAs($user)->getJson('/api/patients');

    $response->assertOk();
    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.id'))->toBe($ownPatient->id);
});

test('appointment exposes only the patient\'s id and name, never cpf/phone/email/birth date', function () {
    $reception = User::factory()->create(['role' => UserRole::Reception]);
    $practitioner = Practitioner::factory()->withWeekdayAvailability()->create();
    $patient = Patient::factory()->create();

    $slot = Carbon::now()->next(Carbon::TUESDAY)->setTime(10, 0);
    $appointment = (new ScheduleAppointmentAction)->execute($patient->id, $practitioner->id, $slot);

    $response = $this->actingAs($reception)->getJson("/api/appointments/{$appointment->id}");

    $response->assertOk()
        ->assertJsonPath('patient.id', $patient->id)
        ->assertJsonPath('patient.name', $patient->name)
        ->assertJsonMissingPath('patient.cpf')
        ->assertJsonMissingPath('patient.phone')
        ->assertJsonMissingPath('patient.email')
        ->assertJsonMissingPath('patient.birth_date');
});

test('practitioner cannot register a patient', function () {
    $practitioner = Practitioner::factory()->create();
    $user = User::factory()->practitionerUser($practitioner)->create();

    $response = $this->actingAs($user)->postJson('/api/patients', [
        'name' => 'New Patient',
        'cpf' => '98765432100',
        'phone' => '11999999999',
        'email' => 'new@example.com',
        'birth_date' => '1990-01-01',
    ]);

    $response->assertForbidden();
});

test('unauthenticated request is rejected', function () {
    $response = $this->getJson('/api/patients');

    $response->assertUnauthorized();
});

test('cpf is stored encrypted in the database, not in plain text', function () {
    $patient = Patient::factory()->create(['cpf' => '12345678901']);

    $raw = DB::table('patients')->where('id', $patient->id)->value('cpf');

    expect($raw)->not->toBe('12345678901')
        ->and(Crypt::decryptString($raw))->toBe('12345678901');
});

test('does not allow registering two patients with the same cpf', function () {
    $reception = User::factory()->create(['role' => UserRole::Reception]);
    Patient::factory()->create(['cpf' => '11122233344']);

    $response = $this->actingAs($reception)->postJson('/api/patients', [
        'name' => 'Another Patient',
        'cpf' => '11122233344',
        'phone' => '11999999999',
        'email' => 'another@example.com',
        'birth_date' => '1990-01-01',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors('cpf');
});
