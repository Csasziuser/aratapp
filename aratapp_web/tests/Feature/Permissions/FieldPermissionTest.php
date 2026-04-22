<?php

use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;


uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('dispatcher eléri a földek oldalt', function () {
    $user = User::factory()->create();
    $user->assignRole('dispatcher');
 
    $this->actingAs($user)
         ->get('/fields')
         ->assertStatus(200);
});
 
test('worker nem éri el a földek oldalt', function () {
    $user = User::factory()->create();
    $user->assignRole('worker');
 
    $this->actingAs($user)
         ->get('/fields')
         ->assertStatus(403);
});
 
test('logisztikus nem éri el a földek oldalt', function () {
    $user = User::factory()->create();
    $user->assignRole('logistics');
 
    $this->actingAs($user)
         ->get('/fields')
         ->assertStatus(403);
});
 
test('super-admin eléri a földek oldalt', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');
 
    $this->actingAs($user)
         ->get('/fields')
         ->assertStatus(200);
});
