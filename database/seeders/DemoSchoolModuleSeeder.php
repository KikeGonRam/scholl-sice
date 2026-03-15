<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSchoolModuleSeeder extends Seeder
{
    public function run(): void
    {
        $school = School::firstOrCreate(
            ['slug' => 'escuela-demo'],
            [
                'name'             => 'Escuela Demo SICE',
                'cct'              => 'CCT-DEMO-001',
                'email'            => 'contacto@escuela-demo.test',
                'city'             => 'Ciudad de Mexico',
                'state'            => 'CDMX',
                'education_levels' => ['primaria', 'secundaria'],
                'plan'             => 'basic',
                'max_students'     => 800,
                'active'           => true,
            ]
        );

        $schoolAdmin = User::firstOrCreate(
            ['email' => 'admin.escuela@sice.test'],
            [
                'name'              => 'Admin Escuela Demo',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
                'school_id'         => $school->id,
                'active'            => true,
            ]
        );

        if ($schoolAdmin->school_id !== $school->id) {
            $schoolAdmin->update(['school_id' => $school->id]);
        }

        if (! $schoolAdmin->hasRole('school-admin')) {
            $schoolAdmin->assignRole('school-admin');
        }

        $schoolYear = SchoolYear::firstOrCreate(
            [
                'school_id'        => $school->id,
                'name'             => '2025-2026',
                'education_level'  => 'secundaria',
            ],
            [
                'start_date'       => '2025-08-26',
                'end_date'         => '2026-07-15',
                'period_type'      => 'trimestral',
                'periods_count'    => 3,
                'status'           => 'active',
                'is_current'       => true,
            ]
        );

        $subjects = [
            ['name' => 'Matematicas', 'code' => 'MAT-SEC-1', 'weekly_hours' => 6],
            ['name' => 'Espanol', 'code' => 'ESP-SEC-1', 'weekly_hours' => 5],
            ['name' => 'Ciencias', 'code' => 'CIE-SEC-1', 'weekly_hours' => 4],
            ['name' => 'Historia', 'code' => 'HIS-SEC-1', 'weekly_hours' => 3],
            ['name' => 'Ingles', 'code' => 'ING-SEC-1', 'weekly_hours' => 4],
        ];

        $subjectModels = collect($subjects)->map(function (array $subject) use ($school) {
            return Subject::firstOrCreate(
                [
                    'school_id' => $school->id,
                    'name'      => $subject['name'],
                ],
                [
                    'code'            => $subject['code'],
                    'education_level' => 'secundaria',
                    'weekly_hours'    => $subject['weekly_hours'],
                    'status'          => 'active',
                ]
            );
        });

        $teachers = [
            ['first_name' => 'Laura', 'last_name' => 'Martinez', 'specialty' => 'Matematicas', 'contract_type' => 'base'],
            ['first_name' => 'Jorge', 'last_name' => 'Ramirez', 'specialty' => 'Ciencias', 'contract_type' => 'interino'],
            ['first_name' => 'Ana', 'last_name' => 'Lopez', 'specialty' => 'Humanidades', 'contract_type' => 'hora-clase'],
        ];

        $teacherModels = collect($teachers)->map(function (array $teacher) use ($school) {
            return Teacher::firstOrCreate(
                [
                    'school_id'  => $school->id,
                    'first_name' => $teacher['first_name'],
                    'last_name'  => $teacher['last_name'],
                ],
                [
                    'specialty'        => $teacher['specialty'],
                    'contract_type'    => $teacher['contract_type'],
                    'education_levels' => ['secundaria'],
                    'status'           => 'active',
                ]
            );
        });

        $teacherModels->each(function (Teacher $teacher, int $index) use ($subjectModels, $school) {
            $assigned = $subjectModels->slice($index, 2)->values();
            if ($assigned->isEmpty()) {
                $assigned = $subjectModels->take(1);
            }

            foreach ($assigned as $subject) {
                $teacher->subjects()->syncWithoutDetaching([
                    $subject->id => [
                        'school_id'       => $school->id,
                        'education_level' => 'secundaria',
                        'status'          => 'active',
                    ],
                ]);
            }
        });

        $groupA = Group::firstOrCreate(
            [
                'school_id'      => $school->id,
                'school_year_id' => $schoolYear->id,
                'name'           => 'A',
                'grade'          => '1',
            ],
            [
                'education_level'  => 'secundaria',
                'shift'            => 'morning',
                'capacity'         => 35,
                'status'           => 'active',
                'tutor_teacher_id' => $teacherModels->first()?->id,
            ]
        );

        $groupB = Group::firstOrCreate(
            [
                'school_id'      => $school->id,
                'school_year_id' => $schoolYear->id,
                'name'           => 'B',
                'grade'          => '1',
            ],
            [
                'education_level'  => 'secundaria',
                'shift'            => 'morning',
                'capacity'         => 35,
                'status'           => 'active',
                'tutor_teacher_id' => $teacherModels->get(1)?->id,
            ]
        );

        foreach ([$groupA, $groupB] as $group) {
            foreach ($subjectModels->take(3) as $subject) {
                $group->subjects()->syncWithoutDetaching([
                    $subject->id => [
                        'school_id'    => $school->id,
                        'teacher_id'   => $teacherModels->first()?->id,
                        'weekly_hours' => $subject->weekly_hours,
                        'status'       => 'active',
                    ],
                ]);
            }
        }

        $this->command->info('DemoSchoolModuleSeeder listo.');
        $this->command->info('Escuela: escuela-demo');
        $this->command->info('Usuario school-admin: admin.escuela@sice.test / password');
    }
}
