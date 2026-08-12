<?php

use App\Domain\Appointment\Actions\ScheduleAppointmentAction;
use App\Domain\User\UserRole;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

test('recepcao ve o cpf completo do paciente', function () {
    $reception = User::factory()->create(['role' => UserRole::Reception]);
    $patient = Patient::factory()->create(['cpf' => '12345678901']);

    $response = $this->actingAs($reception)->getJson("/api/patients/{$patient->id}");

    $response->assertOk()->assertJsonPath('cpf', '12345678901');
});

test('profissional ve o cpf mascarado de um paciente com quem tem consulta', function () {
    $practitioner = Practitioner::factory()->withWeekdayAvailability()->create();
    $user = User::factory()->practitionerUser($practitioner)->create();
    $patient = Patient::factory()->create(['cpf' => '12345678901']);

    $slot = Carbon::now()->next(Carbon::TUESDAY)->setTime(10, 0);
    (new ScheduleAppointmentAction)->execute($patient->id, $practitioner->id, $slot);

    $response = $this->actingAs($user)->getJson("/api/patients/{$patient->id}");

    $response->assertOk()->assertJsonPath('cpf', '***.***.***-01');
});

test('profissional nao pode ver paciente com quem nunca teve consulta', function () {
    $practitioner = Practitioner::factory()->create();
    $user = User::factory()->practitionerUser($practitioner)->create();
    $patient = Patient::factory()->create();

    $response = $this->actingAs($user)->getJson("/api/patients/{$patient->id}");

    $response->assertForbidden();
});

test('listagem de pacientes do profissional so traz quem tem consulta com ele', function () {
    $practitioner = Practitioner::factory()->withWeekdayAvailability()->create();
    $user = User::factory()->practitionerUser($practitioner)->create();
    $ownPatient = Patient::factory()->create();
    Patient::factory()->create(); // paciente de outro profissional, nunca atendido por este

    $slot = Carbon::now()->next(Carbon::TUESDAY)->setTime(10, 0);
    (new ScheduleAppointmentAction)->execute($ownPatient->id, $practitioner->id, $slot);

    $response = $this->actingAs($user)->getJson('/api/patients');

    $response->assertOk();
    expect($response->json('data'))->toHaveCount(1)
        ->and($response->json('data.0.id'))->toBe($ownPatient->id);
});

test('consulta expoe apenas id e nome do paciente, nunca cpf/telefone/e-mail/nascimento', function () {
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

test('profissional nao pode cadastrar paciente', function () {
    $practitioner = Practitioner::factory()->create();
    $user = User::factory()->practitionerUser($practitioner)->create();

    $response = $this->actingAs($user)->postJson('/api/patients', [
        'name' => 'Novo Paciente',
        'cpf' => '98765432100',
        'phone' => '11999999999',
        'email' => 'novo@example.com',
        'birth_date' => '1990-01-01',
    ]);

    $response->assertForbidden();
});

test('requisicao sem autenticacao e rejeitada', function () {
    $response = $this->getJson('/api/patients');

    $response->assertUnauthorized();
});

test('cpf e armazenado cifrado no banco, nao em texto simples', function () {
    $patient = Patient::factory()->create(['cpf' => '12345678901']);

    $raw = DB::table('patients')->where('id', $patient->id)->value('cpf');

    expect($raw)->not->toBe('12345678901')
        ->and(Crypt::decryptString($raw))->toBe('12345678901');
});

test('nao permite cadastrar dois pacientes com o mesmo cpf', function () {
    $reception = User::factory()->create(['role' => UserRole::Reception]);
    Patient::factory()->create(['cpf' => '11122233344']);

    $response = $this->actingAs($reception)->postJson('/api/patients', [
        'name' => 'Outro Paciente',
        'cpf' => '11122233344',
        'phone' => '11999999999',
        'email' => 'outro@example.com',
        'birth_date' => '1990-01-01',
    ]);

    $response->assertStatus(422)->assertJsonValidationErrors('cpf');
});
