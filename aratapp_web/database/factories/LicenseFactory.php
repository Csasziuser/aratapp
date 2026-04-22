<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\License>
 */
class LicenseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'        => $this->faker->randomElement(['T kategória', 'B kategória', 'C+E kategória', 'I. fokozatú permetezői engedély']),
            'description' => $this->faker->optional()->sentence(),
        ];
    }
}
