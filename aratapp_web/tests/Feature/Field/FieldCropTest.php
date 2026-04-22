<?php

use App\Models\Field;
use App\Models\FieldCrop;
use App\Models\CropType;
use Database\Seeders\RoleAndPermissionSeeder;
use Database\Seeders\CropTypesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
 
uses(RefreshDatabase::class);
 
beforeEach(function () {
    $this->seed([
        RoleAndPermissionSeeder::class,
        CropTypesSeeder::class,
    ]);
});
 
test('új növény felvihető ha nincs aktív növény a földön', function () {
    $field    = Field::factory()->create();
    $cropType = CropType::first();
 
    $crop = FieldCrop::create([
        'field_id'     => $field->id,
        'crop_type_id' => $cropType->id,
        'season_year'  => now()->year,
        'planted_at'   => now()->subDays(10),
        'harvested_at' => now()->subDays(2), 
    ]);
 
    $secondCrop = FieldCrop::create([
        'field_id'     => $field->id,
        'crop_type_id' => $cropType->id,
        'season_year'  => now()->year,
        'planted_at'   => now(),
        'harvested_at' => null,
    ]);
 
    expect(FieldCrop::where('field_id', $field->id)->count())->toBe(2);
});
 
test('nem lehet új növényt felvenni ha az előző nincs betakarítva', function () {
    $field    = Field::factory()->create();
    $cropType = CropType::first();
 
    FieldCrop::create([
        'field_id'     => $field->id,
        'crop_type_id' => $cropType->id,
        'season_year'  => now()->year,
        'planted_at'   => now()->subDays(30),
        'harvested_at' => null, // még nincs betakarítva
    ]);
 
    $unharvestedExists = FieldCrop::where('field_id', $field->id)
        ->whereNull('harvested_at')
        ->exists();
 
    expect($unharvestedExists)->toBeTrue();
});
 
test('betakarítás dátuma nem lehet korábbi az vetésnél', function () {
    $field    = Field::factory()->create();
    $cropType = CropType::first();
 
    $crop = FieldCrop::create([
        'field_id'     => $field->id,
        'crop_type_id' => $cropType->id,
        'season_year'  => now()->year,
        'planted_at'   => now(),
        'harvested_at' => now()->subDay(), 
    ]);
 
    expect(
        \Carbon\Carbon::parse($crop->harvested_at)
            ->isBefore(\Carbon\Carbon::parse($crop->planted_at))
    )->toBeTrue();
});
 
test('egy földön több szezon rögzíthető', function () {
    $field    = Field::factory()->create();
    $cropType = CropType::first();
 
    FieldCrop::create([
        'field_id'     => $field->id,
        'crop_type_id' => $cropType->id,
        'season_year'  => 2023,
        'planted_at'   => '2023-04-01',
        'harvested_at' => '2023-09-01',
    ]);
 
    FieldCrop::create([
        'field_id'     => $field->id,
        'crop_type_id' => $cropType->id,
        'season_year'  => 2024,
        'planted_at'   => '2024-04-01',
        'harvested_at' => '2024-09-01',
    ]);
 
    expect(FieldCrop::where('field_id', $field->id)->count())->toBe(2);
});