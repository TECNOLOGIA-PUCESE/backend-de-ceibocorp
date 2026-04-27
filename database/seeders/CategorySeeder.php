<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Frutales', 'description' => 'Plantas que producen frutas'],
            ['name' => 'Medicinales', 'description' => 'Plantas con propiedades curativas y aromáticas'],
            ['name' => 'Maderables', 'description' => 'Plantas para extracción de madera'],
            ['name' => 'Ornamentales', 'description' => 'Plantas decorativas para jardín y hogar'],
            ['name' => 'Citricos', 'description' => 'Plantas que producen cítricos como limones, naranjas, etc.'],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(['name' => $category['name']], $category);
        }
    }
}