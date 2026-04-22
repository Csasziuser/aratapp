<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\License;
use App\Models\UserLicense;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = Hash::make('password');

        User::factory()->create([
            'name' => 'Adminisztrátor',
            'email' => 'admin@aratapp.hu',
            'password' => $password,
        ])->assignRole('super-admin');

        foreach (range(1, 3) as $i) {
            User::factory()->create([
                'name' => "Logisztikus Lajos $i",
                'email' => "logisztikus$i@aratapp.hu",
                'password' => $password,
            ])->assignRole('logistics');
        }

        foreach (range(1, 3) as $i) {
            User::factory()->create([
                'name' => "HR Helga $i",
                'email' => "hr$i@aratapp.hu",
                'password' => $password,
            ])->assignRole('hr-manager');
        }

        foreach (range(1, 3) as $i) {
            User::factory()->create([
                'name' => "Diszpécser Dezső $i",
                'email' => "diszp$i@aratapp.hu",
                'password' => $password,
            ])->assignRole('dispatcher');
        }

        $extraLicenses = [
            'B+E kategória',
            'C kategória',
            'C+E kategória',
            'I. fokozatú permetezői engedély',
            'Rakodógép-kezelői engedély',
        ];

        $allLicenses = License::all()->keyBy('name');

        $workerFixadatos = User::factory()->create([
            'name' => 'Fixadatos Munkás',
            'email' => 'worker@aratapp.hu',
            'password' => $password,
        ])->assignRole('worker');

        if ($allLicenses->has('T kategória')) {
            UserLicense::create([
                'user_id'         => $workerFixadatos->id,
                'license_type_id' => $allLicenses['T kategória']->id,
                'license_number'  => 'T-TESZT001',
                'issued_at'       => now()->subYears(2)->format('Y-m-d'),
                'expires_at'      => now()->addYears(3)->format('Y-m-d'),
            ]);
        }

        if ($allLicenses->has('B kategória')) {
            UserLicense::create([
                'user_id'         => $workerFixadatos->id,
                'license_type_id' => $allLicenses['B kategória']->id,
                'license_number'  => 'B-TESZT001',
                'issued_at'       => now()->subYears(5)->format('Y-m-d'),
                'expires_at'      => now()->addYears(3)->format('Y-m-d'),
            ]);
        }

        User::factory(15)->create([
            'password' => $password,
        ])->each(function ($user) use ($extraLicenses, $allLicenses) {
            $user->assignRole('worker');
 
            
 
            // Minden worker kap T kategóriát
            if ($allLicenses->has('T kategória')) {
                UserLicense::create([
                    'user_id'         => $user->id,
                    'license_type_id' => $allLicenses['T kategória']->id,
                    'license_number'  => 'T-' . strtoupper(substr(md5($user->id . 'T'), 0, 8)),
                    'issued_at'       => now()->subYears(rand(1, 10))->format('Y-m-d'),
                    'expires_at'      => now()->addYears(rand(1, 5))->format('Y-m-d'),
                ]);
            }
 
            // Minden worker kap B kategóriát
            if ($allLicenses->has('B kategória')) {
                UserLicense::create([
                    'user_id'         => $user->id,
                    'license_type_id' => $allLicenses['B kategória']->id,
                    'license_number'  => 'B-' . strtoupper(substr(md5($user->id . 'B'), 0, 8)),
                    'issued_at'       => now()->subYears(rand(1, 15))->format('Y-m-d'),
                    'expires_at'      => now()->addYears(rand(1, 8))->format('Y-m-d'),
                ]);
            }
 
            // Extra jogosítványok
            $shuffled = collect($extraLicenses)->shuffle()->take(rand(0, 2));

            $prefixes = [
                'B+E kategória'                      => 'BE',
                'C kategória'                        => 'C',
                'C+E kategória'                      => 'CE',
                'I. fokozatú permetezői engedély'   => 'PERM1',
                'Rakodógép-kezelői engedély'         => 'RAK',
            ];
 
            foreach ($shuffled as $licenseName) {
 
                $prefix = $prefixes[$licenseName];
 
                UserLicense::create([
                    'user_id'         => $user->id,
                    'license_type_id' => $allLicenses[$licenseName]->id,
                    'license_number'  => $prefix . '-' . strtoupper(substr(md5($user->id . $licenseName), 0, 8)),
                    'issued_at'       => now()->subYears(rand(1, 8))->format('Y-m-d'),
                    'expires_at'      => now()->addYears(rand(1, 5))->format('Y-m-d'),
                ]);
            }
        });
    }
}
