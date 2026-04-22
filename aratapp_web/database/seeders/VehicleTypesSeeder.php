<?php

namespace Database\Seeders;

use App\Models\VehicleType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class VehicleTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            ['name' => 'Traktor', 'description' => 'Mezőgazdasági vontató'],
            ['name' => 'Nyerges vontató', 'description' => 'Nyerges vontató'],
            ['name' => 'Önjáró munkagép', 'description' => 'Betakarítógépek, permetezők, rakodók'],
        ];

        foreach ($types as $type) {
            VehicleType::updateOrCreate(['name' => $type['name']], $type);
        }
    }
}
