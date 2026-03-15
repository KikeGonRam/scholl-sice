<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $roles = [
            'super-admin',
            'school-admin',
            'coordinator',
            'cashier',
            'teacher',
            'secretary',
            'counselor',
            'prefect',
            'student',
            'guardian',
        ];

        foreach ($roles as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // Crear super admin por defecto
        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@sice.test'],
            [
                'name'              => 'Super Administrador',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
                'school_id'         => null,
                'active'            => true,
            ]
        );

        $superAdmin->assignRole('super-admin');

        $this->command->info('✅ Roles creados y super admin listo.');
        $this->command->info('   Email: admin@sice.test');
        $this->command->info('   Password: password');
    }
}
