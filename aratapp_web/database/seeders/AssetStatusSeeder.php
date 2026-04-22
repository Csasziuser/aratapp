<?php

namespace Database\Seeders;

use App\Models\AssetStatus;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AssetStatusSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $statuses = [
            ['name' => 'Aktív',    'slug' => 'aktiv',    'color_code' => '#16a34a'],
            ['name' => 'Szervíz',  'slug' => 'szerviz',  'color_code' => '#ea580c'],
            ['name' => 'Munkában', 'slug' => 'munkaban', 'color_code' => '#2563eb'],
        ];

        foreach ($statuses as $status) {
            AssetStatus::updateOrCreate(
                ['slug' => $status['slug']],
                $status
            );
        }
    }
}
