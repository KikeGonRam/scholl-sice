<?php

namespace App\Http\Controllers\School;

use App\Domain\Enrollment\Actions\AttachGuardianAction;
use App\Domain\Enrollment\Actions\CreateStudentAction;
use App\Domain\Enrollment\Actions\ToggleStudentStatusAction;
use App\Domain\Enrollment\Actions\UpdateStudentAction;
use App\Domain\Enrollment\Services\EnrollmentNumberService;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGuardianRequest;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\School;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentController extends Controller
{
    public function index(School $school, Request $request): Response
    {
        $students = Student::with('guardians')
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q2) => $q2->where('first_name', 'like', "%{$s}%")
                ->orWhere('last_name', 'like', "%{$s}%")
                ->orWhere('enrollment_number', 'like', "%{$s}%")
                ->orWhere('curp', 'like', "%{$s}%")
            )
            )
            ->when($request->status, fn ($q, $v) => $q->where('status', $v)
            )
            ->when($request->level, fn ($q, $v) => $q->where('education_level', $v)
            )
            ->when($request->grade, fn ($q, $v) => $q->where('grade', $v)
            )
            ->latest()
            ->paginate(24)
            ->withQueryString();

        return Inertia::render('School/Students/Index', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'students' => $students->through(fn ($item) => StudentResource::make($item)->resolve()),
            'filters' => $request->only([
                'search', 'status', 'level', 'grade',
            ]),
            'stats' => [
                'total' => Student::count(),
                'active' => Student::where('status', 'active')->count(),
                'withdrawn' => Student::where('status', 'withdrawn')->count(),
            ],
        ]);
    }

    public function create(
        School $school,
        EnrollmentNumberService $service
    ): Response {
        return Inertia::render('School/Students/Create', [
            'school' => $school->only('id', 'name', 'slug'),
            'suggested_enrollment' => $service->generate($school),
        ]);
    }

    public function store(
        StoreStudentRequest $request,
        School $school,
        CreateStudentAction $action
    ): RedirectResponse {
        $student = $action->execute($request, $school);

        return redirect()
            ->route('school.students.show', [$school, $student])
            ->with('success', "Alumno \"{$student->full_name}\" registrado con matrícula {$student->enrollment_number}.");
    }

    public function show(School $school, Student $student): Response
    {
        $student->load('guardians');

        return Inertia::render('School/Students/Show', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'student' => new StudentResource($student),
        ]);
    }

    public function edit(School $school, Student $student): Response
    {
        $student->load('guardians');

        return Inertia::render('School/Students/Edit', [
            'school' => $school->only('id', 'name', 'slug'),
            'student' => new StudentResource($student),
        ]);
    }

    public function update(
        UpdateStudentRequest $request,
        School $school,
        Student $student,
        UpdateStudentAction $action
    ): RedirectResponse {
        $action->execute($request, $student);

        return redirect()
            ->route('school.students.show', [$school, $student])
            ->with('success', "Datos de \"{$student->full_name}\" actualizados.");
    }

    public function destroy(School $school, Student $student): RedirectResponse
    {
        $student->delete();

        return redirect()
            ->route('school.students.index', $school)
            ->with('success', 'Alumno eliminado del sistema.');
    }

    /** Descarga un documento del expediente (acta, CURP) desde el disco privado. */
    public function document(School $school, Student $student, string $document): StreamedResponse
    {
        $path = $student->documents[$document] ?? null;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download(
            $path,
            Str::slug("{$document} {$student->full_name}").'.'.pathinfo($path, PATHINFO_EXTENSION)
        );
    }

    public function toggle(
        School $school,
        Student $student,
        Request $request,
        ToggleStudentStatusAction $action
    ): RedirectResponse {
        $action->execute($student, $request->reason);

        $label = $student->fresh()->status === 'active' ? 'reactivado' : 'dado de baja';

        return back()->with('success', "Alumno {$label} correctamente.");
    }

    public function attachGuardian(
        School $school,
        Student $student,
        StoreGuardianRequest $request,
        AttachGuardianAction $action
    ): RedirectResponse {
        $action->execute($request, $student);

        return back()->with('success', 'Tutor agregado correctamente.');
    }

    public function destroyGuardian(
        School $school,
        Student $student,
        int $guardian
    ): RedirectResponse {
        $student->guardians()->findOrFail($guardian)->delete();

        return back()->with('success', 'Tutor eliminado.');
    }
}
