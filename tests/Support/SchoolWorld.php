<?php

namespace Tests\Support;

use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\FeeConcept;
use App\Models\Grade;
use App\Models\GradeFinal;
use App\Models\Group;
use App\Models\GroupSubject;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Period;
use App\Models\Schedule;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Escuela completa y coherente para las pruebas: ciclo, periodos, docente,
 * materia, grupo, alumno, tutor, calificaciones, asistencia, cobranza y avisos.
 *
 * Crear dos mundos permite comprobar que una escuela nunca ve datos de otra.
 */
final class SchoolWorld
{
    public const STAFF_ROLES = [
        'school-admin', 'coordinator', 'cashier', 'teacher',
        'secretary', 'counselor', 'prefect',
    ];

    public School $school;

    public SchoolYear $year;

    public Period $period;

    public Teacher $teacher;

    public Subject $subject;

    public Group $group;

    public GroupSubject $groupSubject;

    public Student $student;

    public Guardian $guardian;

    public Grade $grade;

    public GradeFinal $final;

    public Attendance $attendance;

    public FeeConcept $concept;

    public Invoice $invoice;

    public Payment $payment;

    public Announcement $announcement;

    public Schedule $schedule;

    /** @var array<string, User> */
    private array $users = [];

    public static function make(string $slug): self
    {
        self::roles();

        $w = new self;

        $w->school = School::factory()->create(['slug' => $slug, 'name' => "Escuela {$slug}"]);
        $id = ['school_id' => $w->school->id];

        $w->year = SchoolYear::factory()->create($id + ['name' => '2026-2027', 'period_type' => 'trimestral']);
        $w->period = Period::factory()->create($id + ['school_year_id' => $w->year->id, 'number' => 1]);
        $w->teacher = Teacher::factory()->create($id + ['user_id' => $w->user('teacher')->id]);
        $w->subject = Subject::factory()->create($id);
        $w->teacher->subjects()->attach($w->subject->id, $id + ['status' => 'active']);

        $w->group = Group::factory()->create($id + [
            'school_year_id' => $w->year->id, 'name' => 'A', 'grade' => '1°',
        ]);
        $w->groupSubject = GroupSubject::factory()->create($id + [
            'group_id' => $w->group->id,
            'subject_id' => $w->subject->id,
            'teacher_id' => $w->teacher->id,
        ]);
        $w->schedule = Schedule::create($id + [
            'group_id' => $w->group->id,
            'subject_id' => $w->subject->id,
            'teacher_id' => $w->teacher->id,
            'day_of_week' => strtolower(now()->englishDayOfWeek),
            'start_time' => '08:00',
            'end_time' => '08:50',
            'classroom' => 'A-1',
            'status' => 'active',
        ]);

        $w->student = Student::factory()->create($id + [
            'user_id' => $w->user('student')->id, 'status' => 'active',
        ]);
        $w->group->students()->attach($w->student->id, $id + [
            'school_year_id' => $w->year->id, 'enrolled_at' => now()->toDateString(),
        ]);
        $w->guardian = Guardian::create($id + [
            'student_id' => $w->student->id,
            'user_id' => $w->user('guardian')->id,
            'first_name' => 'Tutor', 'last_name' => $slug,
            'relationship' => 'tutor', 'is_primary' => true, 'has_portal_access' => true,
        ]);

        $w->grade = Grade::factory()->create($id + [
            'student_id' => $w->student->id,
            'group_subject_id' => $w->groupSubject->id,
            'period_id' => $w->period->id,
            'teacher_id' => $w->teacher->id,
            'final_score' => 9, 'is_approved' => true,
        ]);
        $w->final = GradeFinal::create($id + [
            'student_id' => $w->student->id,
            'group_subject_id' => $w->groupSubject->id,
            'school_year_id' => $w->year->id,
            'average_score' => 9, 'literal_grade' => 'A', 'is_approved' => true,
        ]);
        $w->attendance = Attendance::factory()->create($id + [
            'student_id' => $w->student->id,
            'group_id' => $w->group->id,
            'group_subject_id' => $w->groupSubject->id,
            'period_id' => $w->period->id,
            'date' => now()->toDateString(), 'status' => 'present',
        ]);

        $w->concept = FeeConcept::factory()->create($id);
        $w->invoice = Invoice::factory()->create($id + [
            'student_id' => $w->student->id,
            'fee_concept_id' => $w->concept->id,
            'school_year_id' => $w->year->id,
            'subtotal' => 1500, 'total' => 1500, 'paid_amount' => 500, 'status' => 'partial',
            'due_date' => now()->addDays(10)->toDateString(),
        ]);
        $w->payment = Payment::factory()->create($id + [
            'invoice_id' => $w->invoice->id,
            'registered_by' => $w->user('cashier')->id,
            'amount' => 500, 'payment_method' => 'cash', 'paid_at' => now()->toDateString(),
        ]);
        $w->announcement = Announcement::create($id + [
            'author_id' => $w->user('school-admin')->id,
            'title' => "Aviso de {$slug}", 'content' => 'Contenido del aviso',
            'type' => 'general', 'is_active' => true, 'published_at' => now()->subHour(),
        ]);

        return $w;
    }

    /** Usuario de esta escuela con el rol indicado (siempre el mismo por rol). */
    public function user(string $role): User
    {
        return $this->users[$role] ??= tap(
            User::factory()->create(['school_id' => $this->school->id, 'active' => true]),
            fn (User $user) => $user->assignRole($role)
        );
    }

    public static function superAdmin(): User
    {
        self::roles();

        return tap(User::factory()->create(['school_id' => null]), fn (User $u) => $u->assignRole('super-admin'));
    }

    public static function roles(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['super-admin', ...self::STAFF_ROLES, 'student', 'guardian', 'parent'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}
