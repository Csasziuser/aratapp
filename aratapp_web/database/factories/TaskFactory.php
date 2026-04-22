<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\TaskType;
use App\Models\TaskStatus;
use App\Models\User;
use App\Models\Field;
use App\Models\Vehicle;
use App\Models\Implement;


/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_type_id'  => TaskType::factory(),
            'status_id'     => TaskStatus::factory(),
            'user_id'       => User::factory(),
            'field_id'      => Field::factory(),
            'vehicle_id'    => Vehicle::factory(),
            'implement_id'  => Implement::factory(),
            'planned_start' => $this->faker->dateTimeBetween('now', '+30 days'),
            'planned_end'   => null,
            'actual_start'  => null,
            'actual_end'    => null,
            'notes'         => $this->faker->optional()->sentence(),
        ];
    }
}
