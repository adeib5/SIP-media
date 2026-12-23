<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [];

        foreach (['admin', 'pimpinan', 'pendaftar'] as $name) {
            $roles[$name] = Role::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        }

        $users = [
            [
                'name' => 'Admin SIP MEDIA1',
                'email' => 'admin1@sipmedia.com',
                'password' => 'admin123',
                'role' => 'admin',
            ],
            [
                'name' => 'Admin SIP MEDIA2',
                'email' => 'admin2@sipmedia.com',
                'password' => 'admin456',
                'role' => 'admin',
            ],
            [
                'name' => 'Pimpinan SIP MEDIA',
                'email' => 'pimpinan@sipmedia.com',
                'password' => 'pimpinan123',
                'role' => 'pimpinan',
            ],
            [
                'name' => 'Media Contoh',
                'email' => 'media@sipmedia.com',
                'password' => 'media123',
                'role' => 'pendaftar',
            ],
        ];

        foreach ($users as $userData) {
            $user = User::firstOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => $userData['password'],
                ],
            );

            $user->syncRoles($roles[$userData['role']]);
        }
    }
}
