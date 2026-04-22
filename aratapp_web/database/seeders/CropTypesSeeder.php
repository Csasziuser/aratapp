<?php

namespace Database\Seeders;

use App\Models\CropType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CropTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
         $crops = [
            ['name' => 'Búza',              'variety' => 'Őszi búza',       'description' => 'Legfontosabb hazai kenyérgabona'],
            ['name' => 'Búza',              'variety' => 'Tavaszi búza',    'description' => null],
            ['name' => 'Árpa',              'variety' => 'Őszi árpa',       'description' => 'Sörárpa és takarmányárpa'],
            ['name' => 'Árpa',              'variety' => 'Tavaszi árpa',    'description' => null],
            ['name' => 'Kukorica',          'variety' => 'Szemeskukorica',  'description' => 'Takarmány és étkezési célra'],
            ['name' => 'Kukorica',          'variety' => 'Silókukorica',    'description' => 'Szilázs készítéshez'],
            ['name' => 'Rozs',              'variety' => 'Őszi rozs',       'description' => null],
            ['name' => 'Tritikálé',         'variety' => 'Őszi tritikálé',  'description' => 'Búza-rozs hibrid, takarmánycélra'],
            ['name' => 'Zab',               'variety' => null,              'description' => 'Takarmány és étkezési célra'],
            ['name' => 'Köles',             'variety' => null,              'description' => null],
            ['name' => 'Cirok',             'variety' => 'Szemescirok',     'description' => null],
            ['name' => 'Cirok',             'variety' => 'Szudánifű',       'description' => 'Zöldtakarmány célra'],

            ['name' => 'Napraforgó',        'variety' => 'Étolaj célú',     'description' => 'Legfontosabb hazai olajnövény'],
            ['name' => 'Napraforgó',        'variety' => 'Konfekt',         'description' => 'Nagymagvú, étkezési célra'],
            ['name' => 'Repce',             'variety' => 'Őszi repce',      'description' => 'Olaj és biodízel alapanyag'],
            ['name' => 'Szója',             'variety' => null,              'description' => 'Fehérjenövény, takarmány és élelmiszer'],
            ['name' => 'Len',               'variety' => 'Olajlen',         'description' => null],
            ['name' => 'Mák',               'variety' => null,              'description' => 'Étkezési és gyógyszeripari célra'],
            ['name' => 'Mustár',            'variety' => 'Fehér mustár',    'description' => 'Zöldtrágya és fűszernövény'],

            ['name' => 'Napraforgó',        'variety' => 'Takarmány célú',  'description' => null],
            ['name' => 'Borsó',             'variety' => 'Takarmányborsó',  'description' => 'Fehérjetakarmány'],
            ['name' => 'Borsó',             'variety' => 'Zöldborsó',       'description' => 'Étkezési és ipari feldolgozásra'],
            ['name' => 'Bab',               'variety' => 'Szárazbab',       'description' => null],
            ['name' => 'Lóbab',             'variety' => null,              'description' => 'Takarmánycélra'],
            ['name' => 'Lencse',            'variety' => null,              'description' => null],
            ['name' => 'Csicseriborsó',     'variety' => null,              'description' => null],
            ['name' => 'Lucerna',           'variety' => null,              'description' => 'Évelő takarmánynövény'],
            ['name' => 'Vöröshere',         'variety' => null,              'description' => 'Takarmány és méhlegelő'],
            ['name' => 'Fehérhere',         'variety' => null,              'description' => 'Legelő és méhlegelő'],

            ['name' => 'Burgonya',          'variety' => 'Étkezési',        'description' => null],
            ['name' => 'Burgonya',          'variety' => 'Ipari',           'description' => 'Keményítő és szeszipari célra'],
            ['name' => 'Cukorrépa',         'variety' => null,              'description' => 'Cukoripar alapanyaga'],
            ['name' => 'Takarmányrépa',     'variety' => null,              'description' => 'Állati takarmányozásra'],
            ['name' => 'Csicsóka',          'variety' => null,              'description' => 'Bioetanol és takarmánycélra'],

            ['name' => 'Paradicsom',        'variety' => 'Ipari paradicsom','description' => 'Konzervipari feldolgozásra'],
            ['name' => 'Paprika',           'variety' => 'Fűszerpaprika',   'description' => null],
            ['name' => 'Paprika',           'variety' => 'Étkezési paprika','description' => null],
            ['name' => 'Hagyma',            'variety' => 'Vöröshagyma',     'description' => null],
            ['name' => 'Fokhagyma',         'variety' => null,              'description' => null],
            ['name' => 'Sárgarépa',         'variety' => null,              'description' => null],
            ['name' => 'Petrezselyem',      'variety' => null,              'description' => null],
            ['name' => 'Zeller',            'variety' => null,              'description' => null],
            ['name' => 'Káposzta',          'variety' => 'Fejes káposzta',  'description' => null],
            ['name' => 'Karfiol',           'variety' => null,              'description' => null],
            ['name' => 'Brokkoli',          'variety' => null,              'description' => null],
            ['name' => 'Uborka',            'variety' => 'Konzervuborka',   'description' => 'Ipari feldolgozásra'],
            ['name' => 'Görögdinnye',       'variety' => null,              'description' => null],
            ['name' => 'Sárgadinnye',       'variety' => null,              'description' => null],
            ['name' => 'Tök',               'variety' => 'Olajtök',         'description' => 'Magjáért termesztve'],
            ['name' => 'Tök',               'variety' => 'Étkezési tök',    'description' => null],
            ['name' => 'Csemegekukorica',   'variety' => null,              'description' => 'Ipari és friss fogyasztásra'],

            ['name' => 'Dohány',            'variety' => 'Virginia',        'description' => null],
            ['name' => 'Kenderkender',      'variety' => 'Ipari kender',    'description' => 'Rost és magolaj célra'],
            ['name' => 'Cikória',           'variety' => null,              'description' => 'Kávépótló és inulin alapanyag'],

            ['name' => 'Koriander',         'variety' => null,              'description' => null],
            ['name' => 'Kömény',            'variety' => null,              'description' => null],
            ['name' => 'Kapor',             'variety' => null,              'description' => null],
            ['name' => 'Bazsalikom',        'variety' => null,              'description' => null],

            ['name' => 'Facélia',           'variety' => null,              'description' => 'Méhlegelő és zöldtrágya'],
            ['name' => 'Olajretek',         'variety' => null,              'description' => 'Zöldtrágya és talajlazító'],
            ['name' => 'Tavaszi bükköny',   'variety' => null,              'description' => 'Zöldtrágya és takarmány'],
            ['name' => 'Nyári bükköny',     'variety' => null,              'description' => null],
            ['name' => 'Alexandriai here',  'variety' => null,              'description' => 'Zöldtrágya'],
            ['name' => 'Ugar',              'variety' => null,              'description' => 'Pihentetett terület'],
        ];

        foreach ($crops as $crop) {
            CropType::updateOrCreate(
                ['name' => $crop['name'], 'variety' => $crop['variety']],
                $crop
            );
        }
    }
}
