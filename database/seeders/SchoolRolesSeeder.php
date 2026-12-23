<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class SchoolRolesSeeder extends Seeder
{
    /**
     * Seed usuarios de prueba para cada rol de escuela.
     *
     * NOTA: Requiere que exista al menos una escuela en la base de datos.
     * Ejecutar después de DemoSchoolModuleSeeder.
     */
    public function run(): void
    {
        // Obtener la escuela demo
        $school = School::where('slug', 'escuela-demo')->first();

        if (! $school) {
            $this->command->warn('⚠️  No se encontró la escuela "escuela-demo". Ejecuta primero DemoSchoolModuleSeeder.');

            return;
        }

        $rolesData = [
            [
                'role' => 'school-admin',
                'name' => 'Admin Escuela',
                'email' => 'admin.escuela.demo@sice.test',
                'teacher_data' => null,
            ],
            [
                'role' => 'teacher',
                'name' => 'Profe Demo',
                'email' => 'teacher.demo@sice.test',
                'teacher_data' => [
                    'first_name' => 'Juan',
                    'last_name' => 'Pérez',
                    'specialty' => 'Matemáticas',
                ],
            ],
            [
                'role' => 'cashier',
                'name' => 'Cajero Demo',
                'email' => 'cashier.demo@sice.test',
                'teacher_data' => null,
            ],
            [
                'role' => 'coordinator',
                'name' => 'Coordinador Demo',
                'email' => 'coordinator.demo@sice.test',
                'teacher_data' => null,
            ],
            [
                'role' => 'secretary',
                'name' => 'Secretaria Demo',
                'email' => 'secretary.demo@sice.test',
                'teacher_data' => null,
            ],
            [
                'role' => 'prefect',
                'name' => 'Prefecto Demo',
                'email' => 'prefect.demo@sice.test',
                'teacher_data' => null,
            ],
            [
                'role' => 'counselor',
                'name' => 'Orientador Demo',
                'email' => 'counselor.demo@sice.test',
                'teacher_data' => null,
            ],
        ];

        foreach ($rolesData as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                    'school_id' => $school->id,
                    'active' => true,
                ]
            );

            // Asignar rol
            $role = Role::firstOrCreate(['name' => $data['role'], 'guard_name' => 'web']);
            $user->syncRoles([$role]);

            // Si es teacher, crear registro en teachers
            if ($data['teacher_data']) {
                Teacher::firstOrCreate(
                    [
                        'school_id' => $school->id,
                        'user_id' => $user->id,
                    ],
                    [
                        'first_name' => $data['teacher_data']['first_name'],
                        'last_name' => $data['teacher_data']['last_name'],
                        'specialty' => $data['teacher_data']['specialty'],
                        'status' => 'active',
                    ]
                );
            }

            $this->command->info("✅ Usuario creado: {$data['email']} / password");
        }

        $this->command->info('');
        $this->command->info('📋 Usuarios de prueba creados:');
        $this->command->info('   Todos con password: password');
        $this->command->info('');
        foreach ($rolesData as $data) {
            $this->command->info("   • {$data['role']}: {$data['email']}");
        }
    }
}
