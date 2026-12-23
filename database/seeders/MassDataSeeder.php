<?php

namespace Database\Seeders;

use App\Models\Group;
use App\Models\Guardian;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MassDataSeeder extends Seeder
{
    private const SCHOOLS = 10;

    private const STUDENTS_PER_SCHOOL = 200;

    private const TEACHERS_PER_SCHOOL = 15;

    private const GROUPS_PER_YEAR = 8;

    private const SUBJECTS_PER_SCHOOL = 10;

    public function run(): void
    {
        $this->command->info('🚀 Iniciando generación masiva de datos...');

        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::statement('SET unique_checks=0;');

        try {
            $this->seedSchools();
            $this->command->info('✅ Escuelas creadas');

            $this->seedAcademicStructure();
            $this->command->info('✅ Estructura académica creada');

            $this->seedStudentsAndGuardians();
            $this->command->info('✅ Alumnos creados');

            $this->seedAttendances();
            $this->command->info('✅ Asistencias creadas');

            $this->seedGrades();
            $this->command->info('✅ Calificaciones creadas');

            $this->seedFinance();
            $this->command->info('✅ Finanzas creadas');

            $this->seedDemoUsers();
            $this->command->info('✅ Usuarios de demostración creados');

        } catch (\Throwable $e) {
            $this->command->error('❌ Error: '.$e->getMessage());
            throw $e;
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
            DB::statement('SET unique_checks=1;');
        }

        $this->command->newLine();
        $this->reportCounts();
    }

    private function seedSchools(): void
    {
        for ($i = 0; $i < self::SCHOOLS; $i++) {
            $school = School::factory()->create([
                'name' => fake()->company().' School',
                'slug' => 'school-'.($i + 1).'-'.fake()->slug(),
            ]);

            $year = SchoolYear::create([
                'school_id' => $school->id,
                'name' => '2024-2025',
                'start_date' => '2024-08-19',
                'end_date' => '2025-06-30',
                'period_type' => 'bimestral',
                'periods_count' => 6,
                'status' => 'active',
                'is_current' => true,
                'education_level' => 'secundaria',
            ]);

            $periodDates = [['2024-08-19', '2024-10-11'], ['2024-10-14', '2024-12-06'], ['2025-01-07', '2025-02-28'], ['2025-03-03', '2025-04-25'], ['2025-04-28', '2025-06-13'], ['2025-06-16', '2025-06-30']];
            foreach ($periodDates as $idx => [$start, $end]) {
                Period::create([
                    'school_year_id' => $year->id,
                    'school_id' => $school->id,
                    'name' => ($idx + 1).'° Bimestre',
                    'number' => $idx + 1,
                    'start_date' => $start,
                    'end_date' => $end,
                    'status' => $idx < 3 ? 'closed' : 'pending',
                ]);
            }
        }
    }

    private function seedAcademicStructure(): void
    {
        $schools = School::all();
        foreach ($schools as $school) {
            $subjectIds = [];
            for ($i = 0; $i < self::SUBJECTS_PER_SCHOOL; $i++) {
                $subjectIds[] = DB::table('subjects')->insertGetId([
                    'school_id' => $school->id,
                    'name' => fake()->unique(true)->jobTitle().' '.$i,
                    'education_level' => 'secundaria',
                    'weekly_hours' => 4,
                    'status' => 'active',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            $teachers = Teacher::factory()->count(self::TEACHERS_PER_SCHOOL)->create(['school_id' => $school->id]);
            $year = SchoolYear::where('school_id', $school->id)->first();

            for ($g = 0; $g < self::GROUPS_PER_YEAR; $g++) {
                $group = Group::create([
                    'school_id' => $school->id,
                    'school_year_id' => $year->id,
                    'tutor_teacher_id' => $teachers->random()->id,
                    'name' => chr(65 + ($g % 4)),
                    'grade' => (($g % 3) + 1).'°',
                    'education_level' => 'secundaria',
                    'status' => 'active',
                ]);

                $randomSubjects = collect($subjectIds)->shuffle()->take(8);
                foreach ($randomSubjects as $subId) {
                    DB::table('group_subject')->insertOrIgnore([
                        'school_id' => $school->id,
                        'group_id' => $group->id,
                        'subject_id' => $subId,
                        'teacher_id' => $teachers->random()->id,
                        'weekly_hours' => 4,
                        'status' => 'active',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    private function seedStudentsAndGuardians(): void
    {
        $schools = School::all();
        foreach ($schools as $school) {
            $groups = Group::where('school_id', $school->id)->get();
            if ($groups->isEmpty()) {
                continue;
            }
            $studentsPerGroup = (int) ceil(self::STUDENTS_PER_SCHOOL / $groups->count());
            $yearId = SchoolYear::where('school_id', $school->id)->value('id');

            foreach ($groups as $group) {
                for ($k = 0; $k < $studentsPerGroup; $k++) {
                    $student = Student::create([
                        'school_id' => $school->id,
                        'first_name' => fake('es_MX')->firstName(),
                        'last_name' => fake('es_MX')->lastName(),
                        'education_level' => 'secundaria',
                        'grade' => $group->grade, 'group' => $group->name,
                        'enrollment_number' => $school->id.'-'.$group->id.'-'.$k.rand(100, 999),
                        'status' => 'active',
                    ]);

                    Guardian::create([
                        'school_id' => $school->id,
                        'student_id' => $student->id,
                        'first_name' => fake('es_MX')->firstName(),
                        'last_name' => fake('es_MX')->lastName(),
                        'relationship' => 'Parent',
                        'email' => 'g'.$student->id.'@example.test',
                        'is_primary' => true,
                    ]);

                    DB::table('group_student')->insert([
                        'school_id' => $school->id,
                        'group_id' => $group->id,
                        'student_id' => $student->id,
                        'school_year_id' => $yearId,
                        'enrolled_at' => '2024-08-19',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }
    }

    private function seedAttendances(): void
    {
        $schoolDays = [];
        $start = new \DateTime('2024-08-19');
        $end = new \DateTime('2024-10-31');
        while ($start <= $end) {
            if ($start->format('N') <= 5) {
                $schoolDays[] = $start->format('Y-m-d');
            }
            $start->modify('+1 day');
        }

        $students = DB::table('group_student')->select('student_id', 'group_id', 'school_id')->get();
        foreach ($students->chunk(100) as $chunk) {
            $batch = [];
            foreach ($chunk as $s) {
                $periods = Period::where('school_id', $s->school_id)->get();
                foreach ($schoolDays as $date) {
                    $period = $periods->first(fn ($p) => $date >= $p->start_date->format('Y-m-d') && $date <= $p->end_date->format('Y-m-d'));
                    if (! $period) {
                        continue;
                    }
                    $batch[] = ['school_id' => $s->school_id, 'student_id' => $s->student_id, 'group_id' => $s->group_id, 'period_id' => $period->id, 'date' => $date, 'status' => 'present', 'created_at' => now(), 'updated_at' => now()];
                }
            }
            DB::table('attendances')->insert($batch);
        }
    }

    private function seedGrades(): void
    {
        $groupSubjects = DB::table('group_subject')->get();
        foreach ($groupSubjects->chunk(50) as $chunk) {
            $batch = [];
            foreach ($chunk as $gs) {
                $studentIds = DB::table('group_student')->where('group_id', $gs->group_id)->pluck('student_id');
                $periodIds = Period::where('school_id', $gs->school_id)->limit(1)->pluck('id');
                foreach ($studentIds as $sId) {
                    foreach ($periodIds as $pId) {
                        $batch[] = ['school_id' => $gs->school_id, 'student_id' => $sId, 'group_subject_id' => $gs->id, 'period_id' => $pId, 'teacher_id' => $gs->teacher_id, 'final_score' => rand(7, 10), 'is_approved' => true, 'rubric_scores' => '[]', 'is_locked' => true, 'created_at' => now(), 'updated_at' => now()];
                    }
                }
            }
            DB::table('grades')->insert($batch);
        }
    }

    private function seedFinance(): void
    {
        $schoolIds = School::pluck('id');
        $today = now()->format('Y-m-d');
        foreach ($schoolIds as $sId) {
            $conceptId = DB::table('fee_concepts')->insertGetId(['school_id' => $sId, 'name' => 'Colegiatura', 'amount' => 1500, 'created_at' => now(), 'updated_at' => now()]);
            $students = Student::where('school_id', $sId)->limit(20)->get();
            foreach ($students as $student) {
                DB::table('invoices')->insert([
                    'school_id' => $sId,
                    'student_id' => $student->id,
                    'fee_concept_id' => $conceptId,
                    'folio' => uniqid(),
                    'subtotal' => 1500,
                    'discount_amount' => 0,
                    'surcharge_amount' => 0,
                    'total' => 1500,
                    'due_date' => $today,
                    'issue_date' => $today,
                    'status' => 'pending',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    private function seedDemoUsers(): void
    {
        $school = School::first();
        if ($school) {
            $school->update(['slug' => 'escuela-demo']);
            $password = Hash::make('password');

            User::updateOrCreate(['email' => 'director@sice.test'], ['name' => 'Director Demo', 'password' => $password, 'school_id' => $school->id, 'email_verified_at' => now()])->assignRole('school-admin');

            $teacher = Teacher::where('school_id', $school->id)->first();
            if ($teacher) {
                $tUser = User::updateOrCreate(['email' => 'docente@sice.test'], ['name' => $teacher->full_name, 'password' => $password, 'school_id' => $school->id, 'email_verified_at' => now()]);
                $tUser->assignRole('teacher');
                $teacher->update(['user_id' => $tUser->id]);
            }

            $student = Student::where('school_id', $school->id)->first();
            if ($student) {
                $sUser = User::updateOrCreate(['email' => 'alumno@sice.test'], ['name' => $student->full_name, 'password' => $password, 'school_id' => $school->id, 'email_verified_at' => now()]);
                $sUser->assignRole('student');
                $student->update(['user_id' => $sUser->id]);
            }

            $guardian = Guardian::where('school_id', $school->id)->first();
            if ($guardian) {
                $pUser = User::updateOrCreate(['email' => 'tutor@sice.test'], ['name' => $guardian->full_name, 'password' => $password, 'school_id' => $school->id, 'email_verified_at' => now()]);
                $pUser->assignRole('guardian');
                $guardian->update(['user_id' => $pUser->id]);
            }
        }

        if (! User::where('email', 'admin@sice.test')->exists()) {
            User::create(['name' => 'Super Admin', 'email' => 'admin@sice.test', 'password' => Hash::make('password'), 'email_verified_at' => now()])->assignRole('super-admin');
        }
    }

    private function reportCounts(): void
    {
        foreach (['schools', 'students', 'attendances', 'grades', 'users'] as $t) {
            if (DB::getSchemaBuilder()->hasTable($t)) {
                $this->command->line(ucfirst($t).': '.number_format(DB::table($t)->count()));
            }
        }
    }
}
