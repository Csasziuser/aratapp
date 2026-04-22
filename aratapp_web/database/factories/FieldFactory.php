<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Field>
 */
class FieldFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'             => $this->faker->randomElement(['Kompolt', 'Eger', 'Maklár', 'Andornaktálya']) . ' ' . $this->faker->numberBetween(1, 99),
            'area_hectares'    => $this->faker->randomFloat(2, 1, 100),
            'soil_type'        => $this->faker->randomElement(['Homok', 'Vályog', 'Agyag', null]),
            'description'      => $this->faker->optional()->sentence(),
            'location_polygon' => null,
        ];
    }
}
