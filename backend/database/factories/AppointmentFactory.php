<?php

namespace Database\Factories;

use App\Domain\Appointment\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Practitioner;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'practitioner_id' => Practitioner::factory(),
            'scheduled_at' => $this->nextWeekdaySlot(),
            'duration_minutes' => config('appointments.default_duration_minutes'),
            'status' => AppointmentStatus::Scheduled,
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn () => ['status' => AppointmentStatus::Confirmed]);
    }

    public function inProgress(): static
    {
        return $this->state(fn () => ['status' => AppointmentStatus::InProgress]);
    }

    public function completed(): static
    {
        return $this->state(fn () => ['status' => AppointmentStatus::Completed]);
    }

    public function cancelled(): static
    {
        return $this->state(fn () => [
            'status' => AppointmentStatus::Cancelled,
            'cancellation_initiator' => 'clinic',
            'cancellation_reason' => 'Test reason.',
            'cancelled_at' => now(),
        ]);
    }

    public function noShow(): static
    {
        return $this->state(fn () => ['status' => AppointmentStatus::NoShow]);
    }

    /**
     * Generates a time within the default Mon-Fri 8am-6pm window, to match
     * the default state created by PractitionerFactory::withWeekdayAvailability().
     */
    private function nextWeekdaySlot(): Carbon
    {
        $date = Carbon::now()->addWeek()->startOfWeek()->addDay(); // next Tuesday
        $hour = $this->faker->numberBetween(8, 16);

        return $date->setTime($hour, 0);
    }
}
