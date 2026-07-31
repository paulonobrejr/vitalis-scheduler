<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Popula o banco com pacientes e profissionais fictícios para permitir
 * testar o fluxo de agendamento sem depender de cadastro manual - o
 * desafio permite que essas entidades sejam mockadas, já que o foco
 * está no ciclo de vida da consulta.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('email', 'recepcao@vitalis.example')->exists()) {
            $this->command?->info('Dados de demonstração já existem, seed ignorado.');

            return;
        }

        $reception = User::factory()->create([
            'name' => 'Recepção Vitalis',
            'email' => 'recepcao@vitalis.example',
        ]);

        $practitioners = Practitioner::factory()
            ->withWeekdayAvailability()
            ->count(3)
            ->create();

        User::factory()->practitionerUser($practitioners->first())->create([
            'name' => $practitioners->first()->name,
            'email' => 'profissional@vitalis.example',
        ]);

        $patients = Patient::factory()->count(12)->create();

        $this->call(DemoAppointmentsSeeder::class);

        $this->command?->info("Usuários de demonstração:\n"
            ."  recepção: {$reception->email} / password\n"
            ."  profissional: profissional@vitalis.example / password");
    }
}
