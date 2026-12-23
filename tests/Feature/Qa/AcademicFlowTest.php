<?php

namespace Tests\Feature\Qa;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\GradeFinal;
use App\Models\GradingConfig;
use App\Models\GroupSubject;
use App\Models\Period;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\SchoolWorld;
use Tests\TestCase;

class AcademicFlowTest extends TestCase
{
    use RefreshDatabase;

    private SchoolWorld $w;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-10-15 12:00:00');
        $this->w = SchoolWorld::make('academia');
    }

    private function saveGrade(mixed $score, array $data = []): TestResponse
    {
        return $this->from('/')->put('/s/academia/grades', $data + [
            'group_subject_id' => $this->w->groupSubject->id,
            'period_id' => $this->w->period->id,
            'grades' => [['student_id' => $this->w->student->id, 'final_score' => $score]],
        ]);
    }

    // ── Calificaciones ───────────────────────────────

    /** @return array<string, array{0: float, 1: string, 2: bool}> */
    public static function scoresOfTen(): array
    {
        return [
            'excelente' => [9.5, 'A', true],
            'límite aprobatorio' => [6, 'D', true],
            'justo abajo' => [5.9, 'F', false],
            'cero' => [0, 'F', false],
        ];
    }

    #[DataProvider('scoresOfTen')]
    public function test_final_grade_letter_and_approval(float $score, string $letter, bool $approved): void
    {
        $this->actingAs($this->w->user('teacher'));

        $this->saveGrade($score)->assertSessionHas('success');

        $final = GradeFinal::withoutGlobalScopes()->first();
        $this->assertEquals($score, $final->average_score);
        $this->assertSame([$letter, $approved], [$final->literal_grade, $final->is_approved]);
    }

    public function test_the_scale_of_100_uses_its_own_limits(): void
    {
        GradingConfig::create([
            'school_id' => $this->w->school->id, 'scale_type' => 'numeric_100',
            'min_score' => 0, 'max_score' => 100,
        ]);
        $this->actingAs($this->w->user('coordinator'));

        $this->saveGrade(59);
        $this->assertFalse(GradeFinal::withoutGlobalScopes()->first()->is_approved);

        $this->saveGrade(85);
        $final = GradeFinal::withoutGlobalScopes()->first();
        $this->assertSame(['B', true], [$final->literal_grade, $final->is_approved]);
    }

    public function test_the_average_ignores_periods_without_a_score(): void
    {
        $second = Period::factory()->create([
            'school_id' => $this->w->school->id, 'school_year_id' => $this->w->year->id, 'number' => 2,
        ]);
        $this->actingAs($this->w->user('teacher'));

        $this->saveGrade(8);
        $this->saveGrade(null, ['period_id' => $second->id]);
        $this->assertEquals(8, GradeFinal::withoutGlobalScopes()->first()->average_score);

        $this->saveGrade(10, ['period_id' => $second->id]);
        $this->assertEquals(9, GradeFinal::withoutGlobalScopes()->first()->average_score);
        $this->assertSame(1, GradeFinal::withoutGlobalScopes()->count());
    }

    /** @return array<string, array{0: mixed}> */
    public static function invalidScores(): array
    {
        return ['mayor a la escala' => [10.1], 'negativa' => [-1], 'texto' => ['diez']];
    }

    #[DataProvider('invalidScores')]
    public function test_scores_outside_the_scale_are_rejected(mixed $score): void
    {
        $this->actingAs($this->w->user('teacher'));

        $this->saveGrade($score)->assertSessionHasErrors('grades.0.final_score');
        $this->assertEquals(9, $this->w->grade->fresh()->final_score);
    }

    public function test_a_locked_period_cannot_be_changed(): void
    {
        $this->actingAs($this->w->user('coordinator'));
        $this->patch("/s/academia/grades/lock-period/{$this->w->period->id}")->assertSessionHas('success');

        $this->saveGrade(3)->assertSessionHas('error');
        $this->assertEquals(9, $this->w->grade->fresh()->final_score);
    }

    public function test_a_teacher_only_works_with_their_own_subjects(): void
    {
        $id = ['school_id' => $this->w->school->id];
        $foreign = GroupSubject::factory()->create($id + [
            'group_id' => $this->w->group->id,
            'subject_id' => Subject::factory()->create($id)->id,
            'teacher_id' => Teacher::factory()->create($id)->id,
        ]);
        $this->actingAs($this->w->user('teacher'));

        $this->saveGrade(2, ['group_subject_id' => $foreign->id])->assertNotFound();
        $this->get("/s/academia/grades/edit?group_subject_id={$foreign->id}&period_id={$this->w->period->id}")->assertNotFound();
        $this->put('/s/academia/attendance', [
            'group_subject_id' => $foreign->id, 'date' => '2026-10-15',
            'attendance' => [['student_id' => $this->w->student->id, 'status' => 'absent']],
        ])->assertNotFound();

        $this->actingAs($this->w->user('coordinator'));
        $this->saveGrade(7, ['group_subject_id' => $foreign->id])->assertSessionHas('success');
    }

    public function test_students_outside_the_group_are_rejected(): void
    {
        $outsider = Student::factory()->create(['school_id' => $this->w->school->id]);
        $this->actingAs($this->w->user('teacher'));

        $this->saveGrade(null, ['grades' => [['student_id' => $outsider->id, 'final_score' => 10]]])
            ->assertStatus(422);
        $this->assertSame(0, Grade::withoutGlobalScopes()->where('student_id', $outsider->id)->count());
    }

    public function test_the_report_card_downloads_as_pdf(): void
    {
        $response = $this->actingAs($this->w->user('secretary'))
            ->get("/s/academia/reports/report-card/{$this->w->student->id}/pdf");

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    // ── Asistencia ───────────────────────────────────

    private function saveAttendance(string $status, string $date = '2026-10-15'): TestResponse
    {
        return $this->from('/')->put('/s/academia/attendance', [
            'group_subject_id' => $this->w->groupSubject->id,
            'period_id' => $this->w->period->id,
            'date' => $date,
            'attendance' => [['student_id' => $this->w->student->id, 'status' => $status]],
        ]);
    }

    public function test_attendance_is_updated_not_duplicated(): void
    {
        $this->actingAs($this->w->user('teacher'));

        $this->saveAttendance('absent')->assertSessionHas('success');
        $this->saveAttendance('late')->assertSessionHas('success');

        $this->assertSame(['late'], Attendance::withoutGlobalScopes()->pluck('status')->all());
    }

    public function test_future_attendance_is_rejected(): void
    {
        $this->actingAs($this->w->user('teacher'));

        $this->saveAttendance('present', '2026-10-16')->assertSessionHas('error');
        $this->saveAttendance('excused')->assertSessionHasErrors('attendance.0.status');
        $this->assertSame(1, Attendance::withoutGlobalScopes()->count());
    }

    public function test_an_absence_can_be_justified(): void
    {
        $this->w->attendance->update(['status' => 'absent']);

        $this->actingAs($this->w->user('prefect'))->from('/')->post('/s/academia/attendance/justify', [
            'student_id' => $this->w->student->id, 'date' => '2026-10-15', 'notes' => 'Cita médica',
        ])->assertSessionHas('success');

        $this->assertSame('justified', $this->w->attendance->fresh()->status);
    }

    public function test_the_attendance_percentage_never_exceeds_100(): void
    {
        $other = GroupSubject::factory()->create([
            'school_id' => $this->w->school->id, 'group_id' => $this->w->group->id,
            'subject_id' => Subject::factory()->create(['school_id' => $this->w->school->id])->id,
            'teacher_id' => $this->w->teacher->id,
        ]);
        Attendance::factory()->create([
            'school_id' => $this->w->school->id, 'student_id' => $this->w->student->id,
            'group_id' => $this->w->group->id, 'group_subject_id' => $other->id,
            'period_id' => $this->w->period->id, 'date' => '2026-10-15', 'status' => 'present',
        ]);

        $this->actingAs($this->w->user('coordinator'))
            ->get("/s/academia/attendance?group_id={$this->w->group->id}")
            ->assertInertia(fn ($page) => $page
                ->where('attendanceStats.0.present', 2)
                ->where('attendanceStats.0.percent', fn ($percent) => (float) $percent === 100.0));
    }

    // ── Ciclos escolares ─────────────────────────────

    /** @return array<string, array{0: string, 1: int}> */
    public static function periodTypes(): array
    {
        return [
            'bimestral' => ['bimestral', 6], 'trimestral' => ['trimestral', 3],
            'cuatrimestral' => ['cuatrimestral', 3], 'semestral' => ['semestral', 2],
        ];
    }

    #[DataProvider('periodTypes')]
    public function test_a_new_year_creates_contiguous_periods(string $type, int $count): void
    {
        $this->actingAs($this->w->user('coordinator'))->post('/s/academia/school-years', [
            'name' => '2027-2028', 'start_date' => '2027-08-30', 'end_date' => '2028-07-14',
            'period_type' => $type, 'education_level' => 'secundaria',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $year = SchoolYear::withoutGlobalScopes()->where('name', '2027-2028')->firstOrFail();
        $periods = $year->periods()->orderBy('number')->get();

        $this->assertCount($count, $periods);
        $this->assertSame('2027-08-30', $periods->first()->start_date->toDateString());
        $this->assertSame('2028-07-14', $periods->last()->end_date->toDateString());
        $periods->sliding(2)->each(fn ($pair) => $this->assertSame(
            $pair->first()->end_date->addDay()->toDateString(),
            $pair->last()->start_date->toDateString()
        ));
    }

    public function test_only_one_year_is_current_and_closing_locks_grades(): void
    {
        $this->w->year->update(['status' => 'active', 'is_current' => true]);
        $next = SchoolYear::factory()->create([
            'school_id' => $this->w->school->id, 'name' => '2027-2028', 'status' => 'draft', 'is_current' => false,
        ]);
        $this->actingAs($this->w->user('school-admin'));

        $this->patch("/s/academia/school-years/{$next->id}/activate")->assertSessionHas('success');
        $this->assertSame([$next->id], SchoolYear::withoutGlobalScopes()
            ->where('school_id', $this->w->school->id)->where('is_current', true)->pluck('id')->all());
        $this->assertSame('closed', $this->w->year->fresh()->status);

        Period::factory()->create(['school_id' => $this->w->school->id, 'school_year_id' => $next->id, 'number' => 1]);
        $this->patch("/s/academia/school-years/{$next->id}/close")->assertSessionHas('success');
        $this->assertTrue($next->periods()->first()->grades_locked);
    }

    public function test_cloning_the_same_year_twice_shows_a_message(): void
    {
        $this->actingAs($this->w->user('coordinator'));

        $this->from('/')->post("/s/academia/school-years/{$this->w->year->id}/clone")->assertSessionHas('success');
        $this->from('/')->post("/s/academia/school-years/{$this->w->year->id}/clone")->assertSessionHas('error');

        $this->assertSame(1, SchoolYear::withoutGlobalScopes()->where('name', '2027-2028')->count());
    }
}
