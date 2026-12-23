<?php

namespace Tests\Feature\Qa;

use App\Models\Announcement;
use App\Models\AnnouncementRead;
use App\Models\GradingConfig;
use App\Models\Message;
use App\Models\MessageThread;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\SchoolWorld;
use Tests\TestCase;

class PortalAndPeopleTest extends TestCase
{
    use RefreshDatabase;

    private SchoolWorld $w;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        $this->w = SchoolWorld::make('portal');
    }

    // ── Alumnos y expediente ─────────────────────────

    public function test_enrolling_a_student_assigns_consecutive_numbers_and_private_documents(): void
    {
        $this->actingAs($this->w->user('secretary'));

        foreach (['Ana', 'Luis'] as $name) {
            $this->post('/s/portal/students', [
                'first_name' => $name, 'last_name' => 'Prueba',
                'birth_certificate' => UploadedFile::fake()->create('acta.pdf', 20, 'application/pdf'),
            ])->assertSessionHasNoErrors();
        }

        [$ana, $luis] = Student::withoutGlobalScopes()->where('last_name', 'Prueba')->orderBy('id')->get()->all();
        $number = fn (Student $s) => (int) substr($s->enrollment_number, 5);
        $this->assertSame($number($ana) + 1, $number($luis));

        $path = $ana->documents['birth_certificate'];
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);

        $this->get("/s/portal/students/{$ana->id}/documents/birth_certificate")->assertOk()->assertDownload();
        $this->get("/s/portal/students/{$ana->id}/documents/otro")->assertNotFound();
        $this->actingAs($this->w->user('teacher'))
            ->get("/s/portal/students/{$ana->id}/documents/birth_certificate")->assertForbidden();
    }

    public function test_the_student_page_never_exposes_file_paths(): void
    {
        $this->w->student->update(['documents' => ['curp' => 'schools/1/students/documents/secreto.pdf']]);

        $this->actingAs($this->w->user('teacher'))->get("/s/portal/students/{$this->w->student->id}")
            ->assertOk()->assertDontSee('secreto.pdf')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('student.documents', ['curp']));
    }

    public function test_curp_is_validated_and_unique_per_school(): void
    {
        $this->actingAs($this->w->user('secretary'));
        $student = ['first_name' => 'Eva', 'last_name' => 'Curp', 'curp' => 'PEXE100515MDFRXV09'];

        $this->post('/s/portal/students', ['curp' => 'NO-VALIDA'] + $student)->assertSessionHasErrors('curp');
        $this->post('/s/portal/students', $student)->assertSessionHasNoErrors();
        $this->post('/s/portal/students', $student)->assertSessionHasErrors('curp');
    }

    public function test_lists_are_paginated_with_links(): void
    {
        Student::factory()->count(30)->create(['school_id' => $this->w->school->id]);

        $this->actingAs($this->w->user('secretary'))->get('/s/portal/students')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('students.data', 24)->where('students.last_page', 2)->has('students.links'));
    }

    // ── Cuentas ──────────────────────────────────────

    public function test_a_new_account_is_linked_to_its_profile_by_email(): void
    {
        $teacher = Teacher::factory()->create([
            'school_id' => $this->w->school->id, 'user_id' => null, 'email' => 'nuevo@escuela.test',
        ]);

        $this->actingAs($this->w->user('school-admin'))->post('/s/portal/settings/users', [
            'name' => 'Docente Nuevo', 'email' => 'nuevo@escuela.test', 'role' => 'teacher',
            'password' => 'Clave-segura-1', 'password_confirmation' => 'Clave-segura-1',
        ])->assertSessionHasNoErrors();

        $user = User::firstWhere('email', 'nuevo@escuela.test');
        $this->assertSame($user->id, $teacher->fresh()->user_id);
        $this->assertTrue($user->hasRole('teacher'));
    }

    public function test_a_disabled_account_loses_access_immediately(): void
    {
        $teacher = $this->w->user('teacher');
        $this->actingAs($teacher)->get('/s/portal/groups')->assertOk();

        $this->actingAs($this->w->user('school-admin'))
            ->patch("/s/portal/settings/users/{$teacher->id}/toggle")->assertSessionHas('success');

        $this->actingAs($teacher->fresh())->get('/s/portal/groups')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_an_admin_cannot_disable_their_own_account(): void
    {
        $admin = $this->w->user('school-admin');

        $this->actingAs($admin)->patch("/s/portal/settings/users/{$admin->id}/toggle")->assertStatus(422);
        $this->assertTrue($admin->fresh()->active);
    }

    // ── Portal del alumno ────────────────────────────

    public function test_the_student_sees_only_announcements_for_them(): void
    {
        $make = fn (string $title, array $data) => Announcement::create($data + [
            'school_id' => $this->w->school->id, 'author_id' => $this->w->user('school-admin')->id,
            'title' => $title, 'content' => '…', 'type' => 'general',
            'is_active' => true, 'published_at' => now()->subHour(),
        ]);
        $make('Para alumnos', ['target_audience' => ['students']]);
        $make('Para mi grupo', ['group_ids' => [$this->w->group->id]]);
        $make('Para docentes', ['target_audience' => ['teachers']]);
        $make('Otro grupo', ['group_ids' => [999]]);
        $make('Programado', ['published_at' => now()->addDay()]);
        $make('Vencido', ['expires_at' => now()->subMinute()]);

        $this->actingAs($this->w->user('student'))->get('/student/announcements')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('announcements.data', fn ($rows) => collect($rows)->pluck('title')->sort()->values()->all()
                    === ['Aviso de portal', 'Para alumnos', 'Para mi grupo'])
                ->where('announcements.data.0.is_read', false));

        $this->assertSame(3, AnnouncementRead::count());
        $this->get('/student/announcements')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('announcements.data.0.is_read', true));
        $this->assertSame(3, AnnouncementRead::count());
    }

    public function test_the_dashboard_counts_attendance_taken_by_subject(): void
    {
        $this->travelTo('2026-10-15 12:00:00');
        $this->w->attendance->update(['date' => '2026-10-14', 'status' => 'present']);

        $this->actingAs($this->w->user('student'))->get('/student/dashboard')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('attendanceStats.present', 1));
    }

    public function test_staff_see_how_many_people_read_an_announcement(): void
    {
        $this->actingAs($this->w->user('guardian'))->get('/parent/announcements')->assertOk();
        $this->actingAs($this->w->user('student'))->get('/student/announcements')->assertOk();
        $this->flushSession();

        $this->actingAs($this->w->user('school-admin'))->get('/s/portal/announcements')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('announcements.data.0.reads_count', 2));
    }

    public function test_the_student_writes_only_to_teachers_of_their_school(): void
    {
        $other = SchoolWorld::make('otra');
        $this->actingAs($this->w->user('student'));
        $send = fn (User $to) => $this->from('/')->post('/student/messages', [
            'recipient_user_id' => $to->id, 'subject' => 'Duda', 'body' => 'Hola',
        ]);

        $send($other->user('teacher'))->assertSessionHasErrors('recipient_user_id');
        $send($this->w->user('school-admin'))->assertSessionHasErrors('recipient_user_id');
        $send($this->w->user('teacher'))->assertSessionHasNoErrors();

        $this->assertSame(1, MessageThread::withoutGlobalScopes()->count());
        $this->assertSame('Hola', Message::sole()->body);
    }

    public function test_a_conversation_is_private_and_marks_messages_as_read(): void
    {
        $teacher = $this->w->user('teacher');
        $thread = MessageThread::create([
            'school_id' => $this->w->school->id, 'subject' => 'Tarea',
            'participant_ids' => [$this->w->user('student')->id, $teacher->id], 'last_message_at' => now(),
        ]);
        $message = $thread->messages()->create(['sender_id' => $teacher->id, 'body' => 'Entrega el lunes']);

        $this->actingAs($this->w->user('student'))->get('/student/messages')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('threads.data.0.unread_count', 1)
                ->has('threads.data.0.participants', 2));
        $this->get("/student/messages/{$thread->id}")->assertOk();
        $this->assertContains($this->w->user('student')->id, $message->fresh()->read_by);

        $classmate = User::factory()->create(['school_id' => $this->w->school->id])->assignRole('student');
        Student::factory()->create(['school_id' => $this->w->school->id, 'user_id' => $classmate->id, 'status' => 'active']);
        $this->flushSession();
        $this->actingAs($classmate)->get("/student/messages/{$thread->id}")->assertForbidden();
    }

    public function test_the_student_downloads_only_their_own_files(): void
    {
        $this->actingAs($this->w->user('student'));

        $this->get('/student/boleta')->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get("/student/payments/{$this->w->payment->id}/receipt")->assertOk()->assertDownload();

        $other = SchoolWorld::make('otra');
        $this->get("/student/payments/{$other->payment->id}/receipt")->assertNotFound();
    }

    public function test_the_report_card_can_be_blocked_by_debt(): void
    {
        GradingConfig::create([
            'school_id' => $this->w->school->id, 'scale_type' => 'numeric_10',
            'min_score' => 0, 'max_score' => 10, 'block_report_on_debt' => true,
        ]);
        $this->actingAs($this->w->user('student'));

        $this->from('/student/grades')->get('/student/boleta')->assertRedirect('/student/grades')->assertSessionHas('error');

        $this->w->invoice->update(['paid_amount' => 1500, 'status' => 'paid']);
        $this->get('/student/boleta')->assertOk();
    }

    public function test_changing_the_email_requires_verification_and_must_be_unique(): void
    {
        Notification::fake();
        $student = $this->w->user('student');
        $this->actingAs($student);

        $this->from('/')->patch('/student/profile', ['email' => $this->w->user('teacher')->email])
            ->assertSessionHasErrors('email');
        $this->from('/')->patch('/student/profile', ['email' => 'nuevo@alumno.test'])->assertSessionHasNoErrors();

        $this->assertSame('nuevo@alumno.test', $student->fresh()->email);
        $this->assertNull($student->fresh()->email_verified_at);
    }

    // ── Portal del tutor ─────────────────────────────

    public function test_a_guardian_sees_only_their_own_children(): void
    {
        $other = SchoolWorld::make('otra');
        $this->actingAs($this->w->user('guardian'));

        foreach (['grades', 'attendance', 'finance'] as $section) {
            $this->get("/parent/students/{$this->w->student->id}/{$section}")->assertOk();
            $this->get("/parent/students/{$other->student->id}/{$section}")->assertForbidden();
        }
    }
}
