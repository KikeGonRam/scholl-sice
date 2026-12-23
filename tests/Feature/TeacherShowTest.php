<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\SchoolWorld;
use Tests\TestCase;

class TeacherShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_show_page_includes_full_name(): void
    {
        $school = School::factory()->create();
        $user = User::factory()->create([
            'school_id' => $school->id,
        ]);
        SchoolWorld::roles();
        $user->assignRole('coordinator');

        $teacher = Teacher::factory()->create([
            'school_id' => $school->id,
        ]);

        $response = $this
            ->actingAs($user)
            ->get(route('school.teachers.show', [$school, $teacher]));

        $response->assertOk();
        $response->assertViewHas('page');

        /** @var array{component: string, props: array<string, mixed>} $page */
        $page = $response->viewData('page');

        $this->assertSame('School/Teachers/Show', $page['component']);
        $this->assertArrayHasKey('teacher', $page['props']);

        $teacherProp = $page['props']['teacher'];
        $this->assertIsArray($teacherProp);
        $this->assertArrayHasKey('id', $teacherProp);
        $this->assertArrayHasKey('full_name', $teacherProp);
        $this->assertSame($teacher->id, $teacherProp['id']);
        $this->assertSame($teacher->full_name, $teacherProp['full_name']);
    }
}
