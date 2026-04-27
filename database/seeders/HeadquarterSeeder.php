<?php

namespace Database\Seeders;

use App\Models\Headquarter;
use Illuminate\Database\Seeder;

class HeadquarterSeeder extends Seeder
{
    public function run(): void
    {
        $headquarters = [
            ['name' => 'Sede Unión', 'address' => 'Sede principal, Unión', 'phone' => '01234567890'],
            ['name' => 'Sede Esmeraldas', 'address' => 'Av. Principal, Esmeraldas', 'phone' => '0991234567'],
            ['name' => 'Sede Quinindé',   'address' => 'Calle Central, Quinindé',   'phone' => '0997654321'],
        ];

        foreach ($headquarters as $hq) {
            Headquarter::firstOrCreate(['name' => $hq['name']], $hq);
        }
    }
}