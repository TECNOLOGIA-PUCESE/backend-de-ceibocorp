<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'super_admin', 'description' => 'Acceso total en todas las sedes'],
            ['name' => 'admin',       'description' => 'Acceso total en su propia sede'],
            ['name' => 'bodeguero',   'description' => 'Ver inventario, editar stock y ventas'],
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role['name']], $role);
        }
    }
}