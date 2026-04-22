<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

    $permissions = [
        // Fleet
        "manage_fleet",
        // HR 
        'manage_workers',
        // Tasks / Fields / Dispatcher
        'manage_tasks',
        'manage_fields',
        //Worker
        'view_own_tasks','update_task_status',

        'view_workers', 'view_fleet', 'view_tasks'
    ];

    foreach ($permissions as $p) {
        Permission::updateOrCreate(['name' => $p]);
    }

    Role::updateOrCreate(['name' => 'super-admin']);

    Role::updateOrCreate(['name' => 'logistics'])
        ->givePermissionTo(['manage_fleet','view_workers','view_tasks']);

    Role::updateOrCreate(['name' => 'hr-manager'])
        ->givePermissionTo(['manage_workers','view_tasks']);

    Role::updateOrCreate(['name' => 'dispatcher'])
        ->givePermissionTo(['manage_tasks','manage_fields', 'view_tasks', 'view_workers']);

    Role::updateOrCreate(['name' => 'worker'])
        ->givePermissionTo(['view_own_tasks', 'update_task_status','view_workers','view_tasks']);

    }
}
