<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\VehicleType;
use App\Models\AssetStatus;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Vehicle>
 */
class VehicleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
                return [
            'vehicle_type_id' => VehicleType::inRandomOrder()->first()->id,
            'status_id'       => AssetStatus::inRandomOrder()->first()->id,
            'brand'           => $this->faker->randomElement(['John Deere', 'New Holland', 'Fendt', 'Claas', 'Case IH']),
            'model'           => $this->faker->bothify('??-###'),
            'license_plate'   => $this->faker->unique()->bothify('??-??-##'),
            'vin_number'      => $this->faker->unique()->bothify('???########????'),
            'engine_power_hp' => $this->faker->numberBetween(80, 400),
            'current_hours'   => $this->faker->numberBetween(0, 5000),
        ];
    }
}
