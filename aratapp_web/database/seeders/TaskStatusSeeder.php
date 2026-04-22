<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TaskStatus;

class TaskStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
            $statuses = [
            ['name' => 'Tervezett',     'slug' => 'tervezett'],
            ['name' => 'Folyamatban',   'slug' => 'folyamatban'],
            ['name' => 'Befejezett',    'slug' => 'befejezett'],
            ['name' => 'Megszakított',  'slug' => 'megszakitott'],
            ['name' => 'Törölve',       'slug' => 'torolve'],
        ];
 
        foreach ($statuses as $status) {
            TaskStatus::updateOrCreate(
                ['slug' => $status['slug']],
                $status
            );
        }
    }
}
