<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TaskType;
use App\Models\ImplementType;
use App\Models\License;

class TaskTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
            $taskTypes = [
            [
                'name'            => 'Szántás',
                'slug'            => 'szantas',
                'implement_types' => ['Eke'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Tárcsázás',
                'slug'            => 'tarcsazas',
                'implement_types' => ['Tárcsa'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Tarlóhántás',
                'slug'            => 'tarlohantas',
                'implement_types' => ['Tárcsa'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Talajlazítás',
                'slug'            => 'talajlazitas',
                'implement_types' => ['Talajlazító'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Hengerezés',
                'slug'            => 'hengerezes',
                'implement_types' => ['Henger'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Kultivátoros művelés',
                'slug'            => 'kultivatorozas',
                'implement_types' => ['Kultivátor'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Magágykészítés',
                'slug'            => 'magagykeszites',
                'implement_types' => ['Kombinátor'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Gabonavetés',
                'slug'            => 'gabonavetes',
                'implement_types' => ['Vetőgép'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Kukoricavetés',
                'slug'            => 'kukoricavetes',
                'implement_types' => ['Kukoricavető'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Napraforgóvetés',
                'slug'            => 'napraforgovetes',
                'implement_types' => ['Kukoricavető'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Szervestrágyázás',
                'slug'            => 'szervestragyazas',
                'implement_types' => ['Trágyaszóró'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Hígtrágya-kijuttatás',
                'slug'            => 'higtragyazas',
                'implement_types' => ['Hígtrágyázó'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Permetezés',
                'slug'            => 'permetezes',
                'implement_types' => ['Permetező'],
                'licenses'        => ['T kategória', 'I. fokozatú permetezői engedély'],
            ],
            [
                'name'            => 'Gabonaaratás',
                'slug'            => 'gabonaaratas',
                'implement_types' => [],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Kukoricabetakarítás',
                'slug'            => 'kukoricabetakaritas',
                'implement_types' => [],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Napraforgóbetakarítás',
                'slug'            => 'napraforgobetakaritas',
                'implement_types' => [],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Repcebetakarítás',
                'slug'            => 'repcebetakaritas',
                'implement_types' => [],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Kaszálás',
                'slug'            => 'kaszalas',
                'implement_types' => ['Fűkasza'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Szárzúzás',
                'slug'            => 'szarzuzas',
                'implement_types' => ['Szárzúzó'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Rendsodrás',
                'slug'            => 'rendsodras',
                'implement_types' => ['Rendsodró'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Bálázás',
                'slug'            => 'balazas',
                'implement_types' => ['Bálázó'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Terményszállítás traktorral',
                'slug'            => 'termenyszallitas-traktorral',
                'implement_types' => ['Billenős pótkocsi'],
                'licenses'        => ['T kategória'],
            ],
            [
                'name'            => 'Terményszállítás kamionnal',
                'slug'            => 'termenyszallitas-kamionnal',
                'implement_types' => [],
                'licenses'        => ['C+E kategória'],
            ],
            [
                'name'            => 'Általános szállítás',
                'slug'            => 'altalanos-szallitas',
                'implement_types' => [],
                'licenses'        => ['B kategória'],
            ],[
                'name'            => 'Rakodás',
                'slug'            => 'rakodas',
                'implement_types' => [],
                'licenses'        => ['T kategória', 'Rakodógép-kezelői engedély'],
            ],
            [
                'name'            => 'Öntözés',
                'slug'            => 'ontozes',
                'implement_types' => ['Öntözőgép'],
                'licenses'        => ['T kategória'],
            ],
        ];
 
        foreach ($taskTypes as $data) {
            $taskType = TaskType::updateOrCreate(
                ['slug' => $data['slug']],
                ['name' => $data['name'], 'slug' => $data['slug']]
            );
 
            if (!empty($data['implement_types'])) {
                $implementTypeIds = ImplementType::whereIn('name', $data['implement_types'])
                    ->pluck('id');
                $taskType->allowedImplementTypes()->syncWithoutDetaching($implementTypeIds);
            }
 
            if (!empty($data['licenses'])) {
                $licenseIds = License::whereIn('name', $data['licenses'])
                    ->pluck('id');
                $taskType->requiredLicenses()->syncWithoutDetaching($licenseIds);
            }
        }

    }
}
