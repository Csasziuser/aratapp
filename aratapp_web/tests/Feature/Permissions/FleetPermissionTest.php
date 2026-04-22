<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\RoleAndPermissionSeeder;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RoleAndPermissionSeeder::class);
});

test('logisztikus eléri a flottakezelőt', function () {
    $user = User::factory()->create();
    $user->assignRole('logistics');
 
    $this->actingAs($user)
         ->get('/fleet')
         ->assertStatus(200);
});
 
test('worker nem éri el a flottakezelőt', function () {
    $user = User::factory()->create();
    $user->assignRole('worker');
 
    $this->actingAs($user)
         ->get('/fleet')
         ->assertStatus(403);
});
 
test('hr-manager nem éri el a flottakezelőt', function () {
    $user = User::factory()->create();
    $user->assignRole('hr-manager');
 
    $this->actingAs($user)
         ->get('/fleet')
         ->assertStatus(403);
});
 
test('dispatcher nem éri el a flottakezelőt', function () {
    $user = User::factory()->create();
    $user->assignRole('dispatcher');
 
    $this->actingAs($user)
         ->get('/fleet')
         ->assertStatus(403);
});
 
test('super-admin eléri a flottakezelőt', function () {
    $user = User::factory()->create();
    $user->assignRole('super-admin');
 
    $this->actingAs($user)
         ->get('/fleet')
         ->assertStatus(200);
});
