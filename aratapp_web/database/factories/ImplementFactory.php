<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\ImplementType;
use App\Models\AssetStatus;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Implement>
 */
class ImplementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'implement_type_id'    => ImplementType::inRandomOrder()->first()->id,
            'status_id'            => AssetStatus::inRandomOrder()->first()->id,
            'brand'                => $this->faker->randomElement(['Helti', 'Horsch', 'Amazone', 'Kverneland']),
            'model'                => $this->faker->bothify('??-###'),
            'serial_number'        => $this->faker->unique()->bothify('SN-#########'),
            'min_power_required_hp'=> $this->faker->numberBetween(0, 200),
        ];
    }
}
