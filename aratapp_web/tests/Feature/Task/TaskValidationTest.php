<?php

use App\Models\AssetStatus;
use App\Models\Field;
use App\Models\License;
use App\Models\Task;
use App\Models\TaskStatus;
use App\Models\TaskType;
use App\Models\User;
use App\Models\UserLicense;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\AssetStatusSeeder;
use Database\Seeders\TaskStatusSeeder;
use Database\Seeders\LicenseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
 
uses(RefreshDatabase::class);
 
beforeEach(function () {
    $this->seed([
        RoleAndPermissionSeeder::class,
        AssetStatusSeeder::class,
        TaskStatusSeeder::class,
        LicenseSeeder::class,
    ]);
});
 
test('csak megfelelő jogosítvánnyal rendelkező munkás kaphat feladatot', function () {
    $tKategoria = License::where('name', 'T kategória')->first();
 
    $workerWithLicense = User::factory()->create();
    $workerWithLicense->assignRole('worker');
    UserLicense::create([
        'user_id'         => $workerWithLicense->id,
        'license_type_id' => $tKategoria->id,
        'license_number'  => 'T-11111',
        'issued_at'       => now()->subYears(2),
        'expires_at'      => now()->addYears(3),
    ]);
 
    $workerWithoutLicense = User::factory()->create();
    $workerWithoutLicense->assignRole('worker');
 
    $eligibleWorkers = User::role('worker')
        ->whereHas('userLicenses', function ($q) use ($tKategoria) {
            $q->where('license_type_id', $tKategoria->id)
              ->where(function ($q2) {
                  $q2->whereNull('expires_at')
                     ->orWhere('expires_at', '>=', now()->toDateString());
              });
        })->get();
 
    expect($eligibleWorkers->contains($workerWithLicense))->toBeTrue();
    expect($eligibleWorkers->contains($workerWithoutLicense))->toBeFalse();
});
 
test('lejárt jogosítvánnyal rendelkező munkás nem kaphat feladatot', function () {
    $tKategoria = License::where('name', 'T kategória')->first();
 
    $worker = User::factory()->create();
    $worker->assignRole('worker');
 
    UserLicense::create([
        'user_id'         => $worker->id,
        'license_type_id' => $tKategoria->id,
        'license_number'  => 'T-22222',
        'issued_at'       => now()->subYears(10),
        'expires_at'      => now()->subDay(), 
    ]);
 
    $eligibleWorkers = User::role('worker')
        ->whereHas('userLicenses', function ($q) use ($tKategoria) {
            $q->where('license_type_id', $tKategoria->id)
              ->where(function ($q2) {
                  $q2->whereNull('expires_at')
                     ->orWhere('expires_at', '>=', now()->toDateString());
              });
        })->get();
 
    expect($eligibleWorkers->contains($worker))->toBeFalse();
});
 

 
test('foglalt jármű nem rendelhető új feladathoz ugyanazon a napon', function () {
    $aktiv     = AssetStatus::where('slug', 'aktiv')->first();
    $munkaban  = AssetStatus::where('slug', 'munkaban')->first();
    $tervezett = TaskStatus::where('slug', 'tervezett')->first();
 
    $vehicleType = VehicleType::factory()->create(['name' => 'Traktor']);
    $vehicle     = Vehicle::factory()->create([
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
        'planned_start' => now(),
    ]);
 
    $vehicle->update(['status_id' => $munkaban->id]);
 
    $busyVehicleIds = Task::whereNotIn('status_id',
        TaskStatus::whereIn('slug', ['befejezett', 'torolve', 'megszakitott'])->pluck('id')
    )->whereDate('planned_start', now()->toDateString())
     ->whereNotNull('vehicle_id')
     ->pluck('vehicle_id');
 
    expect($busyVehicleIds->contains($vehicle->id))->toBeTrue();
});
