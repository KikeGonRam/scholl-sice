<?php

namespace App\Http\Controllers\School;

use App\Domain\Academic\Actions\CreateSubjectAction;
use App\Domain\Academic\Actions\UpdateSubjectAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Http\Resources\SubjectResource;
use App\Models\School;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubjectController extends Controller
{
    public function index(School $school, Request $request): Response
    {
        $subjects = Subject::query()
            ->withCount(['teachers', 'groups'])
            ->when($request->search, fn ($q, $s) =>
                $q->where(fn ($q2) =>
                    $q2->where('name', 'like', "%{$s}%")
                        ->orWhere('code', 'like', "%{$s}%")
                )
            )
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->level, fn ($q, $v) => $q->where('education_level', $v))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('School/Subjects/Index', [
            'school'   => $school->only('id', 'name', 'slug', 'logo_url'),
            'subjects' => SubjectResource::collection($subjects),
            'filters'  => $request->only(['search', 'status', 'level']),
            'stats'    => [
                'total'  => Subject::count(),
                'active' => Subject::where('status', 'active')->count(),
            ],
        ]);
    }

    public function create(School $school): Response
    {
        return Inertia::render('School/Subjects/Create', [
            'school' => $school->only('id', 'name', 'slug'),
        ]);
    }

    public function store(
        StoreSubjectRequest $request,
        School $school,
        CreateSubjectAction $action
    ): RedirectResponse
    {
        $subject = $action->execute($request, $school);

        return redirect()
            ->route('school.subjects.show', [$school, $subject])
            ->with('success', "Materia \"{$subject->name}\" creada.");
    }

    public function show(School $school, Subject $subject): Response
    {
        $subject->loadCount(['teachers', 'groups']);

        return Inertia::render('School/Subjects/Show', [
            'school'  => $school->only('id', 'name', 'slug', 'logo_url'),
            'subject' => new SubjectResource($subject),
        ]);
    }

    public function edit(School $school, Subject $subject): Response
    {
        return Inertia::render('School/Subjects/Edit', [
            'school'  => $school->only('id', 'name', 'slug'),
            'subject' => new SubjectResource($subject),
        ]);
    }

    public function update(
        UpdateSubjectRequest $request,
        School $school,
        Subject $subject,
        UpdateSubjectAction $action
    ): RedirectResponse
    {
        $updated = $action->execute($request, $subject);

        return redirect()
            ->route('school.subjects.show', [$school, $updated])
            ->with('success', 'Materia actualizada.');
    }

    public function destroy(School $school, Subject $subject): RedirectResponse
    {
        $subject->delete();

        return redirect()
            ->route('school.subjects.index', $school)
            ->with('success', 'Materia eliminada.');
    }
}
