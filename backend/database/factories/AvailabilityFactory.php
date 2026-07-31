<?php

namespace Database\Factories;

use App\Models\Availability;
use App\Models\Practitioner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Availability>
 */
class AvailabilityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'practitioner_id' => Practitioner::factory(),
            'weekday' => $this->faker->numberBetween(1, 5),
            'starts_at' => '08:00:00',
            'ends_at' => '18:00:00',
        ];
    }
}
