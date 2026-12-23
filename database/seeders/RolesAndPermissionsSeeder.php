<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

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

        // En producción nunca se usa una contraseña conocida: la de config/sice.php o una al azar.
        $email = config('sice.admin.email');
        $password = config('sice.admin.password')
            ?: (app()->isProduction() ? Str::password(20) : 'password');

        $superAdmin = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Super Administrador',
                'password' => Hash::make($password),
                'email_verified_at' => now(),
                'school_id' => null,
                'active' => true,
            ]
        );

        $superAdmin->assignRole('super-admin');

        $this->command?->info("Roles listos. Super administrador: {$email}");

        if ($superAdmin->wasRecentlyCreated && ! config('sice.admin.password')) {
            $this->command?->warn("Contraseña inicial (cámbiala al entrar): {$password}");
        }
    }
}
