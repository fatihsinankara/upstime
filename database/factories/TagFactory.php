<?php

namespace Database\Factories;

use App\Enums\TagColor;
use App\Models\Tag;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tag>
 */
class TagFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => strtoupper(fake()->unique()->lexify('???')),
            'color' => fake()->randomElement(TagColor::cases()),
            'sort_order' => 0,
        ];
    }
}
