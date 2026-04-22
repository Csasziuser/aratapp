<?php

use App\Models\AssetStatus;
use App\Models\Field;
use App\Models\Task;
use App\Models\TaskStatus;
use App\Models\TaskType;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('feladat létrehozásakor a jármű munkában státuszra vált', function () {
    $aktiv   = AssetStatus::factory()->create(['slug' => 'aktiv',   'name' => 'Aktív']);
    $munkaban = AssetStatus::factory()->create(['slug' => 'munkaban','name' => 'Munkában']);
    $tervezett = TaskStatus::factory()->create(['slug' => 'tervezett','name' => 'Tervezett']);
 
    $vehicleType = VehicleType::factory()->create(['name' => 'Traktor']);
    $vehicle = Vehicle::factory()->create([
        'status_id'       => $aktiv->id,
        'vehicle_type_id' => $vehicleType->id,
    ]);
 
    $taskType = TaskType::factory()->create(['name' => 'Szántás', 'slug' => 'szantas']);
    $field    = Field::factory()->create();
    $worker   = User::factory()->create();
 
    Task::create([
        'task_type_id'  => $taskType->id,
        'status_id'     => $tervezett->id,
        'user_id'       => $worker->id,
        'field_id'      => $field->id,
        'vehicle_id'    => $vehicle->id,
        'implement_id'  => null,
        'planned_start' => now()->addDay(),
    ]);
 
    $vehicle->update(['status_id' => $munkaban->id]);
 
    expect($vehicle->fresh()->status->slug)->toBe('munkaban');
});
 
test('feladat befejezésekor a jármű visszaáll aktívra', function () {
    $aktiv    = AssetStatus::factory()->create(['slug' => 'aktiv',    'name' => 'Aktív']);
    $munkaban = AssetStatus::factory()->create(['slug' => 'munkaban', 'name' => 'Munkában']);
    $tervezett  = TaskStatus::factory()->create(['slug' => 'tervezett',  'name' => 'Tervezett']);
    $befejezett = TaskStatus::factory()->create(['slug' => 'befejezett', 'name' => 'Befejezett']);
 
    $vehicleType = VehicleType::factory()->create(['name' => 'Traktor']);
    $vehicle = Vehicle::factory()->create([
        'status_id'       => $munkaban->id,
        'vehicle_type_id' => $vehicleType->id,
    ]);
 
    $taskType = TaskType::factory()->create(['name' => 'Szántás', 'slug' => 'szantas']);
    $field    = Field::factory()->create();
    $worker   = User::factory()->create();
 
    $task = Task::create([
        'task_type_id'  => $taskType->id,
        'status_id'     => $tervezett->id,
        'user_id'       => $worker->id,
        'field_id'      => $field->id,
        'vehicle_id'    => $vehicle->id,
        'implement_id'  => null,
        'planned_start' => now()->addDay(),
    ]);
 
    $task->update(['status_id' => $befejezett->id]);
 
    expect($vehicle->fresh()->status->slug)->toBe('aktiv');
});
