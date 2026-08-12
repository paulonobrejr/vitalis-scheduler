<?php

use App\Models\Appointment;
use App\Models\User;

test('listagem de consultas e paginada por padrao', function () {
    $reception = User::factory()->create();
    Appointment::factory()->count(25)->cancelled()->create();

    $response = $this->actingAs($reception)->getJson('/api/appointments');

    $response->assertOk()
        ->assertJsonCount(20, 'data')
        ->assertJsonPath('meta.per_page', 20)
        ->assertJsonPath('meta.total', 25)
        ->assertJsonPath('meta.last_page', 2);
});

test('per_page e limitado a 100 mesmo se um valor maior for pedido', function () {
    $reception = User::factory()->create();
    Appointment::factory()->count(5)->cancelled()->create();

    $response = $this->actingAs($reception)->getJson('/api/appointments?per_page=999');

    $response->assertOk()->assertJsonPath('meta.per_page', 100);
});

test('filtro de status aceita multiplos valores separados por virgula', function () {
    $reception = User::factory()->create();
    Appointment::factory()->count(2)->cancelled()->create();
    Appointment::factory()->count(3)->completed()->create();
    Appointment::factory()->count(1)->create(); // scheduled, nao deve entrar no filtro abaixo

    $response = $this->actingAs($reception)->getJson('/api/appointments?status=cancelled,completed&per_page=100');

    $response->assertOk()->assertJsonCount(5, 'data');
});
