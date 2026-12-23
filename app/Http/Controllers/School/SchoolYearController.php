<?php

namespace App\Http\Controllers\School;

use App\Domain\Academic\Actions\ActivateSchoolYearAction;
use App\Domain\Academic\Actions\CloneSchoolYearAction;
use App\Domain\Academic\Actions\CloseSchoolYearAction;
use App\Domain\Academic\Actions\CreateSchoolYearAction;
use App\Domain\Academic\Actions\UpdateSchoolYearAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolYearRequest;
use App\Http\Requests\UpdateSchoolYearRequest;
use App\Http\Resources\SchoolYearResource;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SchoolYearController extends Controller
{
    public function index(School $school): Response
    {
        $schoolYears = SchoolYear::withCount('periods')
            ->with('periods')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('School/SchoolYears/Index', [
            'school' => $school->only('id', 'name', 'slug'),
            'schoolYears' => $schoolYears->through(fn ($item) => SchoolYearResource::make($item)->resolve()),
            'current' => new SchoolYearResource(
                SchoolYear::with('periods')
                    ->current()
                    ->first()
            ),
        ]);
    }

    public function create(School $school): Response
    {
        return Inertia::render('School/SchoolYears/Create', [
            'school' => $school->only('id', 'name', 'slug'),
        ]);
    }

    public function store(
        StoreSchoolYearRequest $request,
        School $school,
        CreateSchoolYearAction $action
    ): RedirectResponse {
        $schoolYear = $action->execute($request, $school);

        return redirect()
            ->route('school.school-years.show', [$school, $schoolYear])
            ->with('success', "Ciclo escolar \"{$schoolYear->name}\" creado con {$schoolYear->periods_count} períodos.");
    }

    public function show(School $school, SchoolYear $schoolYear): Response
    {
        $schoolYear->load('periods');

        return Inertia::render('School/SchoolYears/Show', [
            'school' => $school->only('id', 'name', 'slug'),
            'schoolYear' => new SchoolYearResource($schoolYear),
        ]);
    }

    public function edit(School $school, SchoolYear $schoolYear): Response
    {
        abort_unless($schoolYear->isEditable(), 403,
            'Este ciclo no puede editarse porque ya está activo o cerrado.');

        $schoolYear->load('periods');

        return Inertia::render('School/SchoolYears/Edit', [
            'school' => $school->only('id', 'name', 'slug'),
            'schoolYear' => new SchoolYearResource($schoolYear),
        ]);
    }

    public function update(
        UpdateSchoolYearRequest $request,
        School $school,
        SchoolYear $schoolYear,
        UpdateSchoolYearAction $action
    ): RedirectResponse {
        $updated = $action->execute($request, $schoolYear);

        return redirect()
            ->route('school.school-years.show', [$school, $updated])
            ->with('success', "Ciclo \"{$updated->name}\" actualizado.");
    }

    public function destroy(
        School $school,
        SchoolYear $schoolYear
    ): RedirectResponse {
        abort_unless($schoolYear->isEditable(), 403,
            'Solo se pueden eliminar ciclos en borrador.');

        $schoolYear->delete();

        return redirect()
            ->route('school.school-years.index', $school)
            ->with('success', 'Ciclo eliminado correctamente.');
    }

    public function activate(
        School $school,
        SchoolYear $schoolYear,
        ActivateSchoolYearAction $action
    ): RedirectResponse {
        abort_unless($schoolYear->canBeActivated(), 403,
            'Este ciclo no puede activarse.');

        $action->execute($schoolYear);

        return back()->with('success', "Ciclo \"{$schoolYear->name}\" activado como ciclo actual.");
    }

    public function close(
        School $school,
        SchoolYear $schoolYear,
        CloseSchoolYearAction $action
    ): RedirectResponse {
        abort_unless($schoolYear->canBeClosed(), 403,
            'Este ciclo no puede cerrarse.');

        $action->execute($schoolYear);

        return back()->with('success', "Ciclo \"{$schoolYear->name}\" cerrado. Calificaciones bloqueadas.");
    }

    public function clone(
        School $school,
        SchoolYear $schoolYear,
        CloneSchoolYearAction $action
    ): RedirectResponse {
        $clone = $action->execute($schoolYear);

        if (! $clone) {
            return back()->with('error', 'Ya existe un ciclo con el siguiente periodo escolar para ese nivel.');
        }

        return redirect()
            ->route('school.school-years.show', [$school, $clone])
            ->with('success', "Ciclo clonado como \"{$clone->name}\".");
    }
}
