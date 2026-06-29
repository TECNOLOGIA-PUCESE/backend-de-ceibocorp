<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\Headquarter;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roleIds = Role::pluck('id', 'name');
        $hqIds   = Headquarter::pluck('id', 'name');

        $users = [
            [
                'name'            => 'Super Admin',
                'last_name'       => 'Principal',
                'id_card'         => '0000000001',
                'address'         => 'Sede principal, Unión',
                'email'           => 'superadmin@ceibocorp.com',
                'password'        => bcrypt('password'),
                'role_id'         => $roleIds['super_admin'],
                'headquarter_id'  => $hqIds['Sede Unión'],
                'status'          => 'active',
                'email_verified_at' => now(),
            ],
            [
                'name'            => 'Admin',
                'last_name'       => 'Union',
                'id_card'         => '0000000002',
                'address'         => 'Sede principal, Unión',
                'email'           => 'admin@ceibocorp.com',
                'password'        => bcrypt('password'),
                'role_id'         => $roleIds['admin'],
                'headquarter_id'  => $hqIds['Sede Unión'],
                'status'          => 'active',
                'email_verified_at' => now(),
            ],
            [
                'name'            => 'Bodeguero',
                'last_name'       => 'Union',
                'id_card'         => '0000000003',
                'address'         => 'Sede principal, Unión',
                'email'           => 'bodeguero@ceibocorp.com',
                'password'        => bcrypt('password'),
                'role_id'         => $roleIds['bodeguero'],
                'headquarter_id'  => $hqIds['Sede Unión'],
                'status'          => 'active',
                'email_verified_at' => now(),
            ],
            [
                'name'            => 'Admin',
                'last_name'       => 'Esmeraldas',
                'id_card'         => '0000000004',
                'address'         => 'Av. Principal, Esmeraldas',
                'email'           => 'admin.esmeraldas@ceibocorp.com',
                'password'        => bcrypt('password'),
                'role_id'         => $roleIds['admin'],
                'headquarter_id'  => $hqIds['Sede Esmeraldas'],
                'status'          => 'active',
                'email_verified_at' => now(),
            ],
            [
                'name'            => 'Bodeguero',
                'last_name'       => 'Esmeraldas',
                'id_card'         => '0000000005',
                'address'         => 'Av. Principal, Esmeraldas',
                'email'           => 'bodeguero.esmeraldas@ceibocorp.com',
                'password'        => bcrypt('password'),
                'role_id'         => $roleIds['bodeguero'],
                'headquarter_id'  => $hqIds['Sede Esmeraldas'],
                'status'          => 'active',
                'email_verified_at' => now(),
            ],
            [
                'name'            => 'Admin',
                'last_name'       => 'Quinindé',
                'id_card'         => '0000000006',
                'address'         => 'Calle Central, Quinindé',
                'email'           => 'admin.quininde@ceibocorp.com',
                'password'        => bcrypt('password'),
                'role_id'         => $roleIds['admin'],
                'headquarter_id'  => $hqIds['Sede Quinindé'],
                'status'          => 'active',
                'email_verified_at' => now(),
            ],
            [
                'name'            => 'Bodeguero',
                'last_name'       => 'Quinindé',
                'id_card'         => '0000000007',
                'address'         => 'Calle Central, Quinindé',
                'email'           => 'bodeguero.quininde@ceibocorp.com',
                'password'        => bcrypt('password'),
                'role_id'         => $roleIds['bodeguero'],
                'headquarter_id'  => $hqIds['Sede Quinindé'],
                'status'          => 'active',
                'email_verified_at' => now(),
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(['id_card' => $user['id_card']], $user);
        }
    }
}
