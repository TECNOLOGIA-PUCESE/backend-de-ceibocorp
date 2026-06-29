<?php

namespace Database\Seeders;

use App\Models\Plant;
use App\Models\PlantSize;
use App\Models\Stock;
use App\Models\Category;
use App\Models\Headquarter;
use Illuminate\Database\Seeder;

class PlantSeeder extends Seeder
{
    public function run(): void
    {
        $catIds = Category::pluck('id', 'name');
        $hqIds  = Headquarter::pluck('id', 'name');

        $plantsData = [
            // Sede Unión (headquarter_id = $hqIds['Sede Unión'])
            ['name' => 'Mango',     'description' => 'Mango criollo de azúcar',       'category' => 'Frutales',     'headquarter' => 'Sede Unión'],
            ['name' => 'Guayaba',   'description' => 'Guayaba blanca',                'category' => 'Frutales',     'headquarter' => 'Sede Unión'],
            ['name' => 'Sábila',    'description' => 'Sábila aloe vera',              'category' => 'Medicinales',  'headquarter' => 'Sede Unión'],
            ['name' => 'Menta',     'description' => 'Hierbabuena / menta',           'category' => 'Medicinales',  'headquarter' => 'Sede Unión'],
            ['name' => 'Teca',      'description' => 'Teca amarilla',                 'category' => 'Maderables',   'headquarter' => 'Sede Unión'],
            ['name' => 'Laurel',    'description' => 'Laurel de cera',                'category' => 'Maderables',   'headquarter' => 'Sede Unión'],
            ['name' => 'Rosa',      'description' => 'Rosas rojas',                   'category' => 'Ornamentales', 'headquarter' => 'Sede Unión'],
            ['name' => 'Helecho',   'description' => 'Helecho cuero',                 'category' => 'Ornamentales', 'headquarter' => 'Sede Unión'],
            ['name' => 'Limón',     'description' => 'Limón sutil',                   'category' => 'Citricos',     'headquarter' => 'Sede Unión'],
            ['name' => 'Naranja',   'description' => 'Naranja valle',                 'category' => 'Citricos',     'headquarter' => 'Sede Unión'],

            // Sede Esmeraldas
            ['name' => 'Mango',     'description' => 'Mango criollo de azúcar',       'category' => 'Frutales',     'headquarter' => 'Sede Esmeraldas'],
            ['name' => 'Coco',      'description' => 'Coco piangüero',                'category' => 'Frutales',     'headquarter' => 'Sede Esmeraldas'],
            ['name' => 'Sábila',    'description' => 'Sábila aloe vera',              'category' => 'Medicinales',  'headquarter' => 'Sede Esmeraldas'],
            ['name' => 'Jengibre',  'description' => 'Jengibre fresco',               'category' => 'Medicinales',  'headquarter' => 'Sede Esmeraldas'],
            ['name' => 'Teca',      'description' => 'Teca amarilla',                 'category' => 'Maderables',   'headquarter' => 'Sede Esmeraldas'],
            ['name' => 'Cedro',     'description' => 'Cedro amargo',                  'category' => 'Maderables',   'headquarter' => 'Sede Esmeraldas'],
            ['name' => 'Heliconia', 'description' => 'Heliconia roja',                'category' => 'Ornamentales', 'headquarter' => 'Sede Esmeraldas'],
            ['name' => 'Palma',     'description' => 'Palma areca',                   'category' => 'Ornamentales', 'headquarter' => 'Sede Esmeraldas'],
            ['name' => 'Limón',     'description' => 'Limón sutil',                   'category' => 'Citricos',     'headquarter' => 'Sede Esmeraldas'],
            ['name' => 'Naranja',   'description' => 'Naranja valle',                 'category' => 'Citricos',     'headquarter' => 'Sede Esmeraldas'],

            // Sede Quinindé
            ['name' => 'Mango',     'description' => 'Mango criollo de azúcar',       'category' => 'Frutales',     'headquarter' => 'Sede Quinindé'],
            ['name' => 'Papaya',    'description' => 'Papaya hawaiana',               'category' => 'Frutales',     'headquarter' => 'Sede Quinindé'],
            ['name' => 'Sábila',    'description' => 'Sábila aloe vera',              'category' => 'Medicinales',  'headquarter' => 'Sede Quinindé'],
            ['name' => 'Menta',     'description' => 'Hierbabuena / menta',           'category' => 'Medicinales',  'headquarter' => 'Sede Quinindé'],
            ['name' => 'Laurel',    'description' => 'Laurel de cera',                'category' => 'Maderables',   'headquarter' => 'Sede Quinindé'],
            ['name' => 'Cedro',     'description' => 'Cedro amargo',                  'category' => 'Maderables',   'headquarter' => 'Sede Quinindé'],
            ['name' => 'Rosa',      'description' => 'Rosas rojas',                   'category' => 'Ornamentales', 'headquarter' => 'Sede Quinindé'],
            ['name' => 'Palma',     'description' => 'Palma areca',                   'category' => 'Ornamentales', 'headquarter' => 'Sede Quinindé'],
            ['name' => 'Limón',     'description' => 'Limón sutil',                   'category' => 'Citricos',     'headquarter' => 'Sede Quinindé'],
            ['name' => 'Mandarina', 'description' => 'Mandarina casera',              'category' => 'Citricos',     'headquarter' => 'Sede Quinindé'],
        ];

        $sizesData = [
            ['size_name' => 'Pequeño (30cm)',  'unit_price' => 5.00,  'wholesale_price' => 3.50],
            ['size_name' => 'Mediano (60cm)',   'unit_price' => 8.50,  'wholesale_price' => 6.00],
            ['size_name' => 'Grande (1m+)',     'unit_price' => 15.00, 'wholesale_price' => 10.00],
        ];

        foreach ($plantsData as $p) {
            $plant = Plant::firstOrCreate([
                'name'           => $p['name'],
                'headquarter_id' => $hqIds[$p['headquarter']],
            ], [
                'description'   => $p['description'],
                'category_id'   => $catIds[$p['category']],
            ]);

            foreach ($sizesData as $s) {
                $size = PlantSize::firstOrCreate([
                    'plant_id' => $plant->id,
                    'size_name' => $s['size_name'],
                ], [
                    'unit_price'       => $s['unit_price'],
                    'wholesale_price'  => $s['wholesale_price'],
                ]);

                Stock::firstOrCreate([
                    'plant_size_id'  => $size->id,
                    'headquarter_id' => $hqIds[$p['headquarter']],
                ], [
                    'quantity'         => rand(15, 50),
                    'recovery_quantity' => rand(0, 5),
                    'status'           => 'available',
                ]);
            }
        }
    }
}
