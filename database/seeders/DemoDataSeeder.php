<?php

namespace Database\Seeders;

use App\Domain\Finance\Actions\CreateInvoiceAction;
use App\Domain\Finance\Actions\RegisterPaymentAction;
use App\Domain\Finance\Services\ChargeGeneratorService;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\FeeConcept;
use App\Models\Grade;
use App\Models\GradeFinal;
use App\Models\GradeRubric;
use App\Models\GradingConfig;
use App\Models\Group;
use App\Models\GroupSubject;
use App\Models\Guardian;
use App\Models\MessageThread;
use App\Models\Period;
use App\Models\Schedule;
use App\Models\Scholarship;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * Llena la escuela demo con datos ficticios para usar cada módulo y portal:
 * alumnos, tutores, horarios, calificaciones, asistencia, cobranza y mensajes.
 *
 * Los nombres son inventados. Si la escuela ya tiene alumnos, no hace nada.
 */
class DemoDataSeeder extends Seeder
{
    private const NAMES = [
        ['Sofía', 'Aguilar Ríos'], ['Mateo', 'Benítez Luna'], ['Valentina', 'Cano Flores'],
        ['Diego', 'Domínguez Vera'], ['Camila', 'Escobar Neri'], ['Leonardo', 'Fuentes Mora'],
        ['Regina', 'Gallardo Paz'], ['Emiliano', 'Herrera Solís'], ['Ximena', 'Ibarra Téllez'],
        ['Santiago', 'Juárez Olmos'], ['Renata', 'Lara Quiroz'], ['Gael', 'Medina Tapia'],
        ['Natalia', 'Navarro Cruz'], ['Iker', 'Ochoa Salas'], ['Fernanda', 'Pineda Rojas'],
        ['Bruno', 'Quintero Vela'], ['Daniela', 'Robles Arce'], ['Tadeo', 'Sandoval Gil'],
        ['Mariana', 'Trejo Bravo'], ['Rodrigo', 'Urbina León'], ['Paula', 'Vargas Peña'],
        ['Nicolás', 'Yáñez Duarte'], ['Elisa', 'Zamora Rubio'], ['Andrés', 'Zúñiga Prado'],
    ];

    private const SLOTS = [['08:00', '08:50'], ['08:50', '09:40'], ['10:10', '11:00'], ['11:00', '11:50'], ['11:50', '12:40']];

    private const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

    private School $school;

    private SchoolYear $year;

    /** @var array{school_id: int} */
    private array $id;

    public function run(): void
    {
        $this->school = School::where('slug', 'escuela-demo')->firstOrFail();
        $this->id = ['school_id' => $this->school->id];

        if (Student::withoutGlobalScopes()->where($this->id)->exists()) {
            $this->command?->info('DemoDataSeeder: la escuela demo ya tiene alumnos, no se cambia nada.');

            return;
        }

        // Siempre los mismos datos, para que las capturas y las pruebas E2E coincidan.
        mt_srand(2026);

        $this->year = SchoolYear::withoutGlobalScopes()->where($this->id)->where('is_current', true)->firstOrFail();
        $groups = Group::withoutGlobalScopes()->where($this->id)->where('school_year_id', $this->year->id)->orderBy('name')->get();
        $periods = Period::withoutGlobalScopes()->where('school_year_id', $this->year->id)->orderBy('number')->get();
        $periods[0]->update(['status' => 'closed', 'grades_locked' => true]);
        $periods[1]->update(['status' => 'active']);

        $assignments = $this->assignTeachers($groups);
        $students = $this->enrollStudents($groups);

        $this->grades($assignments, $students, $periods);
        $this->attendance($assignments, $students, $periods[1]);
        $this->finance($students);
        $this->communication($groups);

        $this->command?->info('DemoDataSeeder listo. Portales: alumno.demo@sice.test y tutor.demo@sice.test / password');
    }

    /** @return Collection<int, Collection<int, GroupSubject>> materias por grupo */
    private function assignTeachers(Collection $groups): Collection
    {
        $teachers = Teacher::withoutGlobalScopes()->where($this->id)->get()->keyBy('first_name');
        $byCode = [
            'MAT-SEC-1' => 'Juan', 'ESP-SEC-1' => 'Laura', 'CIE-SEC-1' => 'Jorge',
            'HIS-SEC-1' => 'Ana', 'ING-SEC-1' => 'Laura',
        ];
        $subjects = Subject::withoutGlobalScopes()->where($this->id)->whereIn('code', array_keys($byCode))->orderBy('id')->get();

        return $groups->values()->mapWithKeys(function (Group $group, int $offset) use ($subjects, $teachers, $byCode) {
            $assigned = $subjects->map(fn (Subject $subject) => GroupSubject::updateOrCreate(
                ['group_id' => $group->id, 'subject_id' => $subject->id],
                $this->id + [
                    'teacher_id' => $teachers[$byCode[$subject->code]]->id,
                    'weekly_hours' => $subject->weekly_hours,
                    'status' => 'active',
                ]
            ))->values();

            foreach (self::DAYS as $d => $day) {
                foreach (self::SLOTS as $s => [$start, $end]) {
                    // El desfase evita que un docente esté en dos grupos a la vez.
                    $gs = $assigned[($s + $d + $offset) % $assigned->count()];

                    Schedule::create($this->id + [
                        'group_id' => $group->id, 'subject_id' => $gs->subject_id, 'teacher_id' => $gs->teacher_id,
                        'day_of_week' => $day, 'start_time' => $start, 'end_time' => $end,
                        'classroom' => (string) ($offset + 1), 'status' => 'active',
                    ]);
                }
            }

            return [$group->id => $assigned];
        });
    }

    /** @return Collection<int, Student> */
    private function enrollStudents(Collection $groups): Collection
    {
        $student = $this->account('Sofía Aguilar Ríos', 'alumno.demo@sice.test', 'student');
        $guardian = $this->account('Patricia Ríos', 'tutor.demo@sice.test', 'guardian');

        return collect(self::NAMES)->map(function (array $name, int $i) use ($groups, $student, $guardian) {
            [$first, $last] = $name;
            $group = $groups[intdiv($i, 12)];

            $model = Student::create($this->id + [
                'user_id' => $i === 0 ? $student->id : null,
                'first_name' => $first, 'last_name' => $last,
                'email' => $i === 0 ? $student->email : null,
                'birth_date' => Carbon::parse($this->year->start_date)->subYears(12)->subDays($i * 11)->toDateString(),
                'gender' => $i % 2 === 0 ? 'female' : 'male',
                'enrollment_number' => sprintf('%d-%04d', $this->year->start_date->year, $i + 1),
                'education_level' => 'secundaria', 'grade' => $group->grade, 'group' => $group->name,
                'city' => 'Ciudad de México', 'state' => 'CDMX', 'status' => 'active',
            ]);

            $group->students()->attach($model->id, $this->id + [
                'school_year_id' => $this->year->id, 'enrolled_at' => $this->year->start_date->toDateString(),
            ]);

            // La cuenta de tutor tiene dos hijos, uno en cada grupo.
            $linked = in_array($i, [0, 12], true);
            Guardian::create($this->id + [
                'student_id' => $model->id, 'user_id' => $linked ? $guardian->id : null,
                'first_name' => $linked ? 'Patricia' : 'Familia', 'last_name' => $linked ? 'Ríos' : explode(' ', $last)[0],
                'relationship' => $linked ? 'madre' : 'tutor', 'email' => $linked ? $guardian->email : null,
                'is_primary' => true, 'has_portal_access' => $linked,
            ]);

            return $model->setAttribute('group_ref', $group->id)->syncOriginal();
        });
    }

    private function account(string $name, string $email, string $role): User
    {
        return tap(User::firstOrCreate(['email' => $email], [
            'name' => $name, 'password' => Hash::make('password'),
            'email_verified_at' => now(), 'active' => true,
        ] + $this->id), fn (User $user) => $user->syncRoles([$role]));
    }

    private function grades(Collection $assignments, Collection $students, Collection $periods): void
    {
        foreach ([['Examen', 40], ['Tareas', 30], ['Participación', 20], ['Proyecto', 10]] as $i => [$name, $weight]) {
            GradeRubric::firstOrCreate($this->id + ['name' => $name], ['weight' => $weight, 'sort_order' => $i + 1, 'active' => true]);
        }

        $config = GradingConfig::firstOrCreate($this->id, ['scale_type' => 'numeric_10', 'min_score' => 0, 'max_score' => 10]);

        foreach ($students as $i => $student) {
            // Cada alumno tiene su nivel; unos pocos van en riesgo.
            $level = $i % 9 === 5 ? 5.4 : 7.2 + ($i * 7 % 24) / 10;

            foreach ($assignments[$student->group_ref] as $n => $gs) {
                $scores = [];

                foreach ($periods->take(2) as $p => $period) {
                    if ($p === 1 && $n > 2) {
                        continue; // El segundo periodo va a la mitad de su captura.
                    }

                    $score = max(5, min(10, round($level + mt_rand(-8, 8) / 10, 1)));
                    $scores[] = $score;

                    Grade::create($this->id + [
                        'student_id' => $student->id, 'group_subject_id' => $gs->id, 'period_id' => $period->id,
                        'teacher_id' => $gs->teacher_id, 'final_score' => $score,
                        'literal_grade' => $config->literalFor($score), 'is_approved' => $config->isPassing($score),
                        'is_locked' => $p === 0,
                    ]);
                }

                $average = round(array_sum($scores) / count($scores), 2);
                GradeFinal::create($this->id + [
                    'student_id' => $student->id, 'group_subject_id' => $gs->id, 'school_year_id' => $this->year->id,
                    'average_score' => $average, 'literal_grade' => $config->literalFor($average),
                    'is_approved' => $config->isPassing($average),
                ]);
            }
        }
    }

    private function attendance(Collection $assignments, Collection $students, Period $period): void
    {
        $days = collect();
        for ($day = today(); $days->count() < 20; $day = $day->copy()->subDay()) {
            if ($day->isWeekday()) {
                $days->push($day->copy());
            }
        }

        $rows = [];
        foreach ($students as $i => $student) {
            foreach ($days as $day) {
                $roll = mt_rand(1, 100) - ($i % 9 === 5 ? 18 : 0);
                $rows[] = $this->id + [
                    'student_id' => $student->id, 'group_id' => $student->group_ref,
                    'group_subject_id' => $assignments[$student->group_ref][0]->id, 'period_id' => $period->id,
                    'date' => $day->toDateTimeString(),
                    'status' => match (true) {
                        $roll <= 4 => 'absent', $roll <= 7 => 'late', $roll <= 9 => 'justified', default => 'present',
                    },
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }

        collect($rows)->chunk(200)->each(fn (Collection $chunk) => Attendance::insert($chunk->values()->all()));
    }

    private function finance(Collection $students): void
    {
        $concept = fn (string $name, string $code, float $amount, string $frequency) => FeeConcept::firstOrCreate(
            $this->id + ['code' => $code],
            ['name' => $name, 'amount' => $amount, 'frequency' => $frequency, 'due_day' => 10, 'is_mandatory' => true, 'active' => true]
        );
        $enrollment = $concept('Inscripción', 'INS', 2500, 'one_time');
        $tuition = $concept('Colegiatura', 'COL', 1800, 'monthly');

        foreach ([3 => 50, 14 => 25] as $i => $percent) {
            Scholarship::create($this->id + [
                'student_id' => $students[$i]->id, 'fee_concept_id' => $tuition->id,
                'name' => 'Beca de excelencia', 'discount_percent' => $percent, 'fixed_discount' => 0,
                'start_date' => $this->year->start_date->toDateString(), 'active' => true,
            ]);
        }

        $cashier = User::firstWhere('email', 'cashier.demo@sice.test');
        $months = collect();
        for ($month = $this->year->start_date->copy()->startOfMonth(); $month->lte(now()); $month->addMonth()) {
            $months->push($month->copy());
        }
        $months = $months->take(-4)->values();

        foreach ($students as $i => $student) {
            $this->charge($student, $enrollment, $months->first(), $cashier, 1.0, null);

            foreach ($months as $m => $month) {
                $latest = $m === $months->count() - 1;
                $ratio = match (true) {
                    $i % 6 === 4 && $m >= $months->count() - 2 => 0.0, // debe los últimos dos meses
                    $latest && $i % 4 === 0 => 0.0,
                    $latest && $i % 4 === 1 => 0.5,
                    default => 1.0,
                };
                $this->charge($student, $tuition, $month, $cashier, $ratio, $month->format('Y-m'));
            }
        }

        app(ChargeGeneratorService::class)->markOverdue($this->school);
    }

    private function charge(Student $student, FeeConcept $concept, Carbon $month, User $cashier, float $ratio, ?string $reference): void
    {
        $invoice = app(CreateInvoiceAction::class)->execute([
            'student_id' => $student->id, 'fee_concept_id' => $concept->id, 'school_year_id' => $this->year->id,
            'subtotal' => $concept->amount, 'due_date' => $month->copy()->day(10)->toDateString(), 'reference_month' => $reference,
        ], $this->school);
        $invoice->forceFill(['issue_date' => $month->toDateString()])->save();

        if ($ratio > 0) {
            app(RegisterPaymentAction::class)->execute(
                $invoice,
                round((float) $invoice->total * $ratio, 2),
                ['cash', 'transfer', 'card'][mt_rand(0, 2)],
                min($month->copy()->day(mt_rand(2, 10))->toDateString(), today()->toDateString()),
                null, null, $cashier->id
            );
        }
    }

    private function communication(Collection $groups): void
    {
        $author = User::firstWhere('email', 'admin.escuela@sice.test');

        foreach ([
            ['Bienvenida al ciclo escolar', 'Gracias por acompañarnos un año más. En este portal encontrarás calificaciones, asistencia y pagos.', 'general', null, true, 20],
            ['Junta con madres, padres y tutores', 'Los esperamos el viernes a las 9:00 en el auditorio para revisar los resultados del primer trimestre.', 'event', ['parents'], false, 5],
            ['Feria de ciencias', 'Cada equipo presentará su proyecto en el patio central. Entrega de carteles con la maestra de Ciencias.', 'academic', ['students', 'parents'], false, 3],
            ['Captura de calificaciones', 'El segundo periodo cierra el próximo viernes. Revisen que todas sus materias estén completas.', 'administrative', ['teachers'], false, 2],
            ['Simulacro de evacuación', 'Mañana a las 11:00 habrá simulacro. Sigan las indicaciones de prefectura.', 'urgent', null, false, 1],
        ] as [$title, $content, $type, $audience, $pinned, $daysAgo]) {
            Announcement::create($this->id + [
                'author_id' => $author->id, 'title' => $title, 'content' => $content, 'type' => $type,
                'target_audience' => $audience, 'is_pinned' => $pinned, 'is_active' => true,
                'published_at' => now()->subDays($daysAgo),
            ]);
        }

        $student = User::firstWhere('email', 'alumno.demo@sice.test');
        $teacher = User::firstWhere('email', 'teacher.demo@sice.test');
        $thread = MessageThread::create($this->id + [
            'subject' => 'Duda sobre la tarea de fracciones',
            'participant_ids' => [$student->id, $teacher->id], 'last_message_at' => now()->subHour(),
        ]);
        $thread->messages()->create(['sender_id' => $student->id, 'body' => 'Profe, ¿el ejercicio 5 se entrega con procedimiento?', 'read_by' => [$teacher->id]]);
        $thread->messages()->create(['sender_id' => $teacher->id, 'body' => 'Sí, Sofía. Con procedimiento y el resultado simplificado.']);
    }
}
