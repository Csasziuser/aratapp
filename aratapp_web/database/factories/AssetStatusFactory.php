<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AssetStatus>
 */
class AssetStatusFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $statuses = [
            ['name' => 'Aktív',     'slug' => 'aktiv',     'color_code' => '#16a34a'],
            ['name' => 'Szervíz',   'slug' => 'szerviz',   'color_code' => '#ea580c'],
            ['name' => 'Munkában',  'slug' => 'munkaban',  'color_code' => '#2563eb'],
        ];

        $status = $this->faker->randomElement($statuses);

        return [
            'name'       => $status['name'],
            'slug'       => $status['slug'],
            'color_code' => $status['color_code'],
        ];
    }
}
