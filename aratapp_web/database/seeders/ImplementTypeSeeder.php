<?php

namespace Database\Seeders;

use App\Models\ImplementType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ImplementTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $types = [
            'Eke',
            'Tárcsa',
            'Talajlazító',
            'Henger',
            'Kultivátor',
            'Kombinátor',
 
            'Vetőgép',
            'Kukoricavető',
 
            'Műtrágyaszóró',
            'Trágyaszóró',
            'Hígtrágyázó',
 
            'Permetező',
 
            'Fűkasza',
            'Szárzúzó',
            'Rendsodró',
            'Bálázó',
 
            'Billenős pótkocsi',

            'Öntözőgép',
        ];
 
        foreach ($types as $name) {
            ImplementType::updateOrCreate(
                ['name' => $name],
                ['name' => $name]
            );
        }
    }
}
