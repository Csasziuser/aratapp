<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Field;
use App\Models\CropType;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\FieldCrop>
 */
class FieldCropFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'field_id'     => Field::factory(),
            'crop_type_id' => CropType::factory(),
            'season_year'  => $this->faker->year(),
            'planted_at'   => $this->faker->dateTimeBetween('-1 year', 'now'),
            'harvested_at' => null,
        ];
    }
}
