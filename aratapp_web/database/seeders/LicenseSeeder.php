<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\License;

class LicenseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $licenses = [
        ['name' => 'AM kategória',          'description' => 'Segédmotoros kerékpár'],
        ['name' => 'A kategória',           'description' => 'Motorkerékpár'],
        ['name' => 'B kategória',           'description' => 'Személyautó (max 3500 kg)'],
        ['name' => 'B+E kategória',         'description' => 'B kategória + pótkocsi'],
        ['name' => 'C kategória',           'description' => 'Tehergépjármű (7500 kg felett)'],
        ['name' => 'C+E kategória',         'description' => 'Nyerges vontató, kamion + pótkocsi'],
        ['name' => 'T kategória',           'description' => 'Traktor és önjáró munkagép'],

        ['name' => 'I. fokozatú permetezői engedély',  'description' => 'Saját gazdaságban végzett növényvédelem'],

        ['name' => 'Rakodógép-kezelői engedély', 'description' => 'Önjáró teleszkópos rakodógép kezelése'],
    ];

        foreach ($licenses as $license) {
            License::updateOrCreate(
                ['name' => $license['name']],
                $license
            );
        }
    }
}
