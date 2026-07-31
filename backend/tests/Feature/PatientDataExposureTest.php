<?php

use App\Domain\User\UserRole;
use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\User;

test('recepcao ve o cpf completo do paciente', function () {
    $reception = User::factory()->create(['role' => UserRole::Reception]);
    $patient = Patient::factory()->create(['cpf' => '12345678901']);

    $response = $this->actingAs($reception)->getJson("/api/patients/{$patient->id}");

    $response->assertOk()->assertJsonPath('cpf', '12345678901');
});

test('profissional ve o cpf do paciente mascarado', function () {
    $practitioner = Practitioner::factory()->create();
    $user = User::factory()->practitionerUser($practitioner)->create();
    $patient = Patient::factory()->create(['cpf' => '12345678901']);

    $response = $this->actingAs($user)->getJson("/api/patients/{$patient->id}");

    $response->assertOk()->assertJsonPath('cpf', '***.***.***-01');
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
