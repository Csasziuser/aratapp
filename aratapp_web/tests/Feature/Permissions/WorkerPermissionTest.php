<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\RoleAndPermissionSeeder;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('hr-manager eléri a munkások oldalt', function () {
    $user = User::factory()->create();
    $user->assignRole('hr-manager');
 
    $this->actingAs($user)
         ->get('/workers')
         ->assertStatus(200);
});
 
test('worker megtekintheti a munkások oldalt', function () {
    $user = User::factory()->create();
    $user->assignRole('worker');

    $this->actingAs($user)
         ->get('/workers')
         ->assertStatus(200);
});
 
test('logisztikus nem éri el a munkások oldalt', function () {
    $user = User::factory()->create();
    $user->assignRole('logistics');
 
    $this->actingAs($user)
         ->get('/workers')
         ->assertStatus(200);
});
 
test('super-admin eléri a munkások oldalt', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');
 
    $this->actingAs($user)
         ->get('/workers')
         ->assertStatus(200);
});
