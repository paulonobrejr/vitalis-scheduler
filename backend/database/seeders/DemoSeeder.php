<?php

namespace Database\Seeders;

use App\Models\Patient;
use App\Models\Practitioner;
use App\Models\User;
use Illuminate\Database\Seeder;

// Patient/practitioner data is mocked; the focus is the appointment
// lifecycle.
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('email', 'reception@vitalis.example')->exists()) {
            $this->command->info('Demo data already exists, seed skipped.');

            return;
        }

        $reception = User::factory()->create([
            'name' => 'Vitalis Reception',
            'email' => 'reception@vitalis.example',
        ]);

        $practitioners = Practitioner::factory()
            ->withWeekdayAvailability()
            ->count(3)
            ->create();

        User::factory()->practitionerUser($practitioners->first())->create([
            'name' => $practitioners->first()->name,
            'email' => 'practitioner@vitalis.example',
        ]);

        $patients = Patient::factory()->count(12)->create();

        $this->call(DemoAppointmentsSeeder::class);

        $this->command->info("Demo users:\n"
            ."  reception: {$reception->email} / password\n"
            .'  practitioner: practitioner@vitalis.example / password');
    }
}
