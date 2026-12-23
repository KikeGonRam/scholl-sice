<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\SchoolWorld;
use Tests\TestCase;

/**
 * Una escuela nunca puede leer ni modificar los datos de otra, ni siquiera
 * cambiando el identificador en la dirección o en el formulario.
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private SchoolWorld $own;

    private SchoolWorld $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->own = SchoolWorld::make('propia');
        $this->other = SchoolWorld::make('ajena');
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function foreignRecords(): array
    {
        return [
            'ver alumno' => ['get', 'students/{student}'],
            'editar alumno' => ['get', 'students/{student}/edit'],
            'borrar alumno' => ['delete', 'students/{student}'],
            'dar de baja alumno' => ['patch', 'students/{student}/toggle'],
            'ver docente' => ['get', 'teachers/{teacher}'],
            'borrar docente' => ['delete', 'teachers/{teacher}'],
            'ver materia' => ['get', 'subjects/{subject}'],
            'borrar materia' => ['delete', 'subjects/{subject}'],
            'ver grupo' => ['get', 'groups/{group}'],
            'borrar grupo' => ['delete', 'groups/{group}'],
            'ver ciclo' => ['get', 'school-years/{year}'],
            'cerrar ciclo' => ['patch', 'school-years/{year}/close'],
            'cerrar periodo' => ['patch', 'grades/lock-period/{period}'],
            'ver boleta' => ['get', 'grades/report-card/{student}'],
            'ver asistencia' => ['get', 'attendance/report/{student}'],
            'ver comunicado' => ['get', 'announcements/{announcement}'],
            'borrar comunicado' => ['delete', 'announcements/{announcement}'],
            'ver cuenta' => ['get', 'finance/students/{student}'],
            'cancelar cargo' => ['patch', 'finance/invoices/{invoice}/cancel'],
            'registrar pago' => ['post', 'finance/invoices/{invoice}/payment'],
            'boleta en PDF' => ['get', 'reports/report-card/{student}/pdf'],
            'estado de cuenta en PDF' => ['get', 'reports/account-statement/{student}/pdf'],
            'cambiar rol de usuario' => ['patch', 'settings/users/{teacherUser}/role'],
            'borrar usuario' => ['delete', 'settings/users/{teacherUser}'],
        ];
    }

    #[DataProvider('foreignRecords')]
    public function test_record_of_another_school_is_unreachable(string $method, string $path): void
    {
        $uri = '/s/propia/'.preg_replace_callback(
            '/\{(\w+)\}/',
            fn (array $m): string => (string) ($m[1] === 'teacherUser'
                ? $this->other->user('teacher')->id
                : $this->other->{$m[1]}->getKey()),
            $path
        );

        $response = $this->actingAs($this->own->user('school-admin'))->{$method}($uri);

        $this->assertContains($response->status(), [403, 404], "{$method} {$uri} respondió {$response->status()}.");

        // Y el dato ajeno sigue intacto.
        $this->assertDatabaseHas('students', ['id' => $this->other->student->id, 'status' => 'active', 'deleted_at' => null]);
        $this->assertDatabaseHas('invoices', ['id' => $this->other->invoice->id, 'status' => 'partial']);
        $this->assertDatabaseHas('announcements', ['id' => $this->other->announcement->id]);
        $this->assertDatabaseHas('users', ['id' => $this->other->user('teacher')->id]);
        $this->assertDatabaseHas('periods', ['id' => $this->other->period->id, 'grades_locked' => false]);
    }

    public function test_staff_cannot_enter_another_school(): void
    {
        foreach (SchoolWorld::STAFF_ROLES as $role) {
            $this->actingAs($this->own->user($role))->get('/s/ajena/students')->assertForbidden();
        }
    }

    public function test_inactive_school_is_closed(): void
    {
        $this->own->school->update(['active' => false]);

        $this->actingAs($this->own->user('school-admin'))->get('/s/propia/students')->assertNotFound();
    }

    public function test_grades_cannot_be_saved_for_a_student_of_another_school(): void
    {
        $this->actingAs($this->own->user('school-admin'))
            ->put('/s/propia/grades', [
                'group_subject_id' => $this->own->groupSubject->id,
                'period_id' => $this->own->period->id,
                'grades' => [['student_id' => $this->other->student->id, 'final_score' => 5]],
            ])
            ->assertSessionHasErrors('grades.0.student_id');

        $this->assertDatabaseMissing('grades', [
            'school_id' => $this->own->school->id, 'student_id' => $this->other->student->id,
        ]);
    }

    public function test_attendance_cannot_be_saved_for_a_student_of_another_school(): void
    {
        $student = ['student_id' => $this->other->student->id, 'status' => 'absent'];
        $user = $this->own->user('school-admin');

        $this->actingAs($user)->put('/s/propia/attendance', [
            'group_subject_id' => $this->own->groupSubject->id,
            'date' => now()->toDateString(), 'attendance' => [$student],
        ])->assertSessionHasErrors('attendance.0.student_id');

        $this->actingAs($user)->post('/s/propia/attendance/bulk', [
            'group_id' => $this->own->group->id,
            'date' => now()->toDateString(), 'attendance' => [$student],
        ])->assertSessionHasErrors('attendance.0.student_id');

        $this->actingAs($user)->post('/s/propia/attendance/justify', [
            'student_id' => $this->other->student->id,
            'date' => now()->toDateString(), 'notes' => 'x',
        ])->assertSessionHasErrors('student_id');
    }

    public function test_charges_cannot_be_created_with_records_of_another_school(): void
    {
        $user = $this->own->user('cashier');

        $this->actingAs($user)->post('/s/propia/finance/invoices', [
            'student_id' => $this->other->student->id,
            'fee_concept_id' => $this->other->concept->id,
            'subtotal' => 100, 'due_date' => now()->addDay()->toDateString(),
        ])->assertSessionHasErrors(['student_id', 'fee_concept_id']);

        $this->actingAs($user)->post('/s/propia/finance/generate-charges', [
            'fee_concept_id' => $this->other->concept->id,
            'school_year_id' => $this->other->year->id,
        ])->assertSessionHasErrors(['fee_concept_id', 'school_year_id']);
    }

    public function test_lists_only_show_own_records(): void
    {
        $this->actingAs($this->own->user('school-admin'))
            ->get('/s/propia/students')
            ->assertInertia(fn ($page) => $page
                ->where('stats.total', 1)
                ->has('students.data', 1)
                ->where('students.data.0.id', $this->own->student->id));
    }
}
