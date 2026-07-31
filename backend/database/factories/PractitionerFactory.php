<?php

namespace Database\Factories;

use App\Models\Practitioner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Practitioner>
 */
class PractitionerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Dr(a). '.$this->faker->lastName(),
            'specialty' => $this->faker->randomElement([
                'Clínica Geral',
                'Cardiologia',
                'Dermatologia',
                'Pediatria',
                'Ortopedia',
            ]),
        ];
    }

    /**
     * Cria o profissional ja com uma janela de atendimento padrao
     * (segunda a sexta, 08h-18h).
     */
    public function withWeekdayAvailability(): static
    {
        return $this->afterCreating(function (Practitioner $practitioner) {
            foreach (range(1, 5) as $weekday) {
                $practitioner->availabilities()->create([
                    'weekday' => $weekday,
                    'starts_at' => '08:00:00',
                    'ends_at' => '18:00:00',
                ]);
            }
        });
    }
}
