<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Slot>
 */
class SlotFactory extends Factory
{
    public function definition(): array
    {
        return [
            'capacity' => $this->faker->numberBetween(1, 10),
            'remaining' => $this->faker->numberBetween(0, 10),
        ];
    }
}
