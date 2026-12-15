<?php

namespace Database\Factories;

use App\Models\Maintenance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Maintenance>
 */
class MaintenanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'description' => fake()->sentence(),
            'starts_at' => now()->addDay(),
            'ends_at' => now()->addDay()->addHours(2),
            'is_public' => true,
        ];
    }

    public function active(): static
    {
        return $this->state(fn () => [
            'starts_at' => now()->subMinutes(30),
            'ends_at' => now()->addHour(),
        ]);
    }
}
