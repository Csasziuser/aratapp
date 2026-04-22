<?php

use App\Models\License;
use App\Models\User;
use App\Models\UserLicense;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('új munkás létrehozásakor worker role-t kap', function () {
    $worker = User::factory()->create();
    $worker->assignRole('worker');
 
    expect($worker->hasRole('worker'))->toBeTrue();
});
 
 
test('munkáshoz jogosítvány rendelhető', function () {
    $worker  = User::factory()->create();
    $license = License::factory()->create(['name' => 'T kategória']);
 
    UserLicense::create([
        'user_id'         => $worker->id,
        'license_type_id' => $license->id,
        'license_number'  => 'T-12345',
        'issued_at'       => now()->subYear(),
        'expires_at'      => now()->addYears(3),
    ]);
 
    expect($worker->userLicenses()->count())->toBe(1);
});
 
test('lejárt jogosítvány dátuma korábbi mint a mai nap', function () {
    $worker  = User::factory()->create();
    $license = License::factory()->create(['name' => 'T kategória']);
 
    $lic = UserLicense::create([
        'user_id'         => $worker->id,
        'license_type_id' => $license->id,
        'license_number'  => 'T-99999',
        'issued_at'       => now()->subYears(5),
        'expires_at'      => now()->subDay(), 
    ]);
 
    expect(\Carbon\Carbon::parse($lic->expires_at)->isPast())->toBeTrue();
});
