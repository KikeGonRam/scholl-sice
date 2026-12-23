<?php

namespace Tests\Feature\Qa;

use App\Models\Announcement;
use App\Models\GradeRubric;
use App\Models\GradingConfig;
use App\Models\Group;
use App\Models\School;
use App\Models\SchoolNotificationSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\SchoolWorld;
use Tests\TestCase;

/**
 * Alta, edición y baja de cada catálogo tal como lo envían los formularios.
 */
class FormsTest extends TestCase
{
    use RefreshDatabase;

    private SchoolWorld $w;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->w = SchoolWorld::make('formas');
    }

    /** @return array<string, array{0: string, 1: class-string, 2: array<string, mixed>, 3: string}> */
    public static function catalogs(): array
    {
        return [
            'alumnos' => ['students', Student::class, [
                'first_name' => 'Ana', 'last_name' => 'Nueva', 'birth_date' => '2012-05-10',
                'gender' => 'female', 'education_level' => 'secundaria', 'grade' => '1', 'group' => 'A',
            ], 'last_name'],
            'docentes' => ['teachers', Teacher::class, [
                'first_name' => 'Luis', 'last_name' => 'Nuevo', 'contract_type' => 'base',
                'education_levels' => ['secundaria'],
            ], 'last_name'],
            'materias' => ['subjects', Subject::class, [
                'name' => 'Robótica', 'code' => 'ROB-1', 'education_level' => 'secundaria', 'weekly_hours' => 3,
            ], 'name'],
            'grupos' => ['groups', Group::class, [
                'name' => 'Z', 'grade' => '3°', 'education_level' => 'secundaria', 'shift' => 'morning', 'capacity' => 30,
            ], 'name'],
            'comunicados' => ['announcements', Announcement::class, [
                'title' => 'Junta', 'content' => 'Lunes a las 9', 'type' => 'event',
                'target_audience' => ['parents'], 'is_pinned' => true,
            ], 'title'],
        ];
    }

    #[DataProvider('catalogs')]
    public function test_create_edit_and_delete(string $path, string $model, array $data, string $field): void
    {
        $this->actingAs($this->w->user('school-admin'));

        if ($path === 'groups') {
            $data['school_year_id'] = $this->w->year->id;
        }

        $this->post("/s/formas/{$path}", $data)->assertSessionHasNoErrors()->assertRedirect();
        $record = $model::withoutGlobalScopes()->where($field, $data[$field])->firstOrFail();
        $this->assertSame($this->w->school->id, $record->school_id);

        $this->put("/s/formas/{$path}/{$record->id}", [$field => 'Editado'] + $data)
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Editado', $record->fresh()->{$field});

        $this->delete("/s/formas/{$path}/{$record->id}")->assertRedirect();
        $this->assertNull($model::find($record->id));

        $this->post("/s/formas/{$path}", [])->assertSessionHasErrors();
    }

    public function test_the_announcement_is_visible_until_its_last_day_ends(): void
    {
        $this->travelTo('2026-10-15 09:00:00');
        $this->actingAs($this->w->user('secretary'))->post('/s/formas/announcements', [
            'title' => 'Hoy termina', 'content' => '…', 'type' => 'general',
            'published_at' => '2026-10-14', 'expires_at' => '2026-10-15',
        ])->assertSessionHasNoErrors();
        $visible = fn () => Announcement::active()->published()->where('title', 'Hoy termina')->exists();

        $this->assertTrue($visible());
        $this->travelTo('2026-10-16 00:01:00');
        $this->assertFalse($visible());
    }

    public function test_guardians_can_be_added_and_removed(): void
    {
        $this->actingAs($this->w->user('secretary'));
        $student = $this->w->student;

        $this->post("/s/formas/students/{$student->id}/guardians", [
            'first_name' => 'Rosa', 'last_name' => 'Nueva', 'relationship' => 'madre', 'is_primary' => true,
        ])->assertSessionHasNoErrors();

        // Solo puede haber un tutor principal.
        $this->assertSame(['Rosa'], $student->guardians()->where('is_primary', true)->pluck('first_name')->all());

        $this->delete("/s/formas/students/{$student->id}/guardians/{$this->w->guardian->id}")->assertRedirect();
        $this->assertSame(['Rosa'], $student->guardians()->pluck('first_name')->all());
    }

    public function test_settings_are_saved(): void
    {
        $this->actingAs($this->w->user('school-admin'));

        $this->post('/s/formas/settings/general', ['name' => 'Nuevo nombre', 'logo' => UploadedFile::fake()->image('logo.png', 80, 80)])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Nuevo nombre', $this->w->school->fresh()->name);

        $this->post('/s/formas/settings/notifications', ['notify_payment_overdue' => true, 'admin_email' => 'direccion@escuela.test'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('direccion@escuela.test', SchoolNotificationSetting::withoutGlobalScopes()->firstWhere('school_id', $this->w->school->id)->admin_email);
    }

    public function test_rubric_weights_must_add_up_to_100(): void
    {
        $this->actingAs($this->w->user('school-admin'));
        $config = [
            'scale_type' => 'numeric_10', 'min_score' => 0, 'max_score' => 10,
            'max_absences_alert' => 3, 'max_absences_percent' => 20,
        ];

        $this->post('/s/formas/settings/grading', $config + ['rubrics' => [
            ['name' => 'Examen', 'weight' => 60], ['name' => 'Tareas', 'weight' => 30],
        ]])->assertSessionHasErrors('rubrics');
        $this->assertSame(0, GradeRubric::withoutGlobalScopes()->count());

        $this->post('/s/formas/settings/grading', $config + ['rubrics' => [
            ['name' => 'Examen', 'weight' => 60], ['name' => 'Tareas', 'weight' => 40],
        ]])->assertSessionHasNoErrors();
        $this->assertSame(2, GradeRubric::withoutGlobalScopes()->count());
        $this->assertEquals(10, GradingConfig::withoutGlobalScopes()->first()->max_score);
    }

    public function test_the_super_admin_manages_schools(): void
    {
        $this->actingAs(SchoolWorld::superAdmin());

        $this->post('/admin/schools', ['name' => 'Colegio Nuevo', 'plan' => 'basic', 'max_students' => 100])
            ->assertSessionHasNoErrors()->assertRedirect();
        $school = School::where('name', 'Colegio Nuevo')->firstOrFail();
        $this->assertSame('colegio-nuevo', $school->slug);

        $this->put(route('admin.schools.update', $school), ['name' => 'Colegio Editado', 'plan' => 'professional', 'max_students' => 200])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('Colegio Editado', $school->fresh()->name);

        $this->patch(route('admin.schools.toggle', $school->fresh()))->assertRedirect();
        $this->assertFalse($school->fresh()->active);
    }

    public function test_sample_forms_reject_html_attachments(): void
    {
        $this->actingAs($this->w->user('secretary'))->post('/s/formas/students', [
            'first_name' => 'X', 'last_name' => 'Y',
            'birth_certificate' => UploadedFile::fake()->createWithContent('acta.html', '<script>alert(1)</script>'),
        ])->assertSessionHasErrors('birth_certificate');
    }
}
