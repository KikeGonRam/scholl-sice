<?php

namespace App\Http\Controllers\School;

use App\Domain\Academic\Actions\CreateTeacherAction;
use App\Domain\Academic\Actions\UpdateTeacherAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTeacherRequest;
use App\Http\Requests\UpdateTeacherRequest;
use App\Http\Resources\TeacherResource;
use App\Models\School;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TeacherController extends Controller
{
    public function index(School $school, Request $request): Response
    {
        $teachers = Teacher::query()
            ->withCount('subjects')
            ->when($request->search, fn ($q, $s) =>
                $q->where(fn ($q2) =>
                    $q2->where('first_name', 'like', "%{$s}%")
                        ->orWhere('last_name', 'like', "%{$s}%")
                        ->orWhere('rfc', 'like', "%{$s}%")
                        ->orWhere('curp', 'like', "%{$s}%")
                )
            )
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->contract_type, fn ($q, $v) => $q->where('contract_type', $v))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('School/Teachers/Index', [
            'school'   => $school->only('id', 'name', 'slug', 'logo_url'),
            'teachers' => TeacherResource::collection($teachers),
            'filters'  => $request->only(['search', 'status', 'contract_type']),
            'stats'    => [
                'total'     => Teacher::count(),
                'active'    => Teacher::where('status', 'active')->count(),
                'withdrawn' => Teacher::where('status', 'withdrawn')->count(),
            ],
        ]);
    }

    public function create(School $school): Response
    {
        return Inertia::render('School/Teachers/Create', [
            'school' => $school->only('id', 'name', 'slug'),
        ]);
    }

    public function store(
        StoreTeacherRequest $request,
        School $school,
        CreateTeacherAction $action
    ): RedirectResponse
    {
        $teacher = $action->execute($request, $school);

        return redirect()
            ->route('school.teachers.show', [$school, $teacher])
            ->with('success', "Docente \"{$teacher->full_name}\" registrado correctamente.");
    }

    public function show(School $school, Teacher $teacher): Response
    {
        $teacher->loadCount('subjects');

        return Inertia::render('School/Teachers/Show', [
            'school'  => $school->only('id', 'name', 'slug', 'logo_url'),
            'teacher' => new TeacherResource($teacher),
        ]);
    }

    public function edit(School $school, Teacher $teacher): Response
    {
        return Inertia::render('School/Teachers/Edit', [
            'school'  => $school->only('id', 'name', 'slug'),
            'teacher' => new TeacherResource($teacher),
        ]);
    }

    public function update(
        UpdateTeacherRequest $request,
        School $school,
        Teacher $teacher,
        UpdateTeacherAction $action
    ): RedirectResponse
    {
        $updated = $action->execute($request, $teacher);

        return redirect()
            ->route('school.teachers.show', [$school, $updated])
            ->with('success', "Docente actualizado correctamente.");
    }

    public function destroy(School $school, Teacher $teacher): RedirectResponse
    {
        $teacher->delete();

        return redirect()
            ->route('school.teachers.index', $school)
            ->with('success', 'Docente eliminado del sistema.');
    }
}
