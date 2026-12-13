<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Access;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Access::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach (Access::defaultRoles() as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        // Akun awal. Ganti kata sandi setelah login pertama.
        $accounts = [
            ['Super Admin', 'Administrator', 'admin@bidan.test'],
            ['Bidan', 'Bd. Siti Rahmawati, S.Tr.Keb', 'bidan@bidan.test'],
            ['Admin/Resepsionis', 'Dewi Lestari', 'resepsionis@bidan.test'],
            ['Petugas Farmasi', 'Andi Pratama', 'farmasi@bidan.test'],
        ];

        foreach ($accounts as [$role, $name, $email]) {
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $name,
                'password' => 'password',
                'is_active' => true,
                'str_number' => $role === 'Bidan' ? '1234567890123456' : null,
            ]);
            $user->syncRoles([$role]);
        }
    }
}
