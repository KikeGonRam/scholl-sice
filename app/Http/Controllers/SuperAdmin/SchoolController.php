<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Domain\School\Actions\CreateSchoolAction;
use App\Domain\School\Actions\ToggleSchoolStatusAction;
use App\Domain\School\Actions\UpdateSchoolAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolRequest;
use App\Http\Requests\UpdateSchoolRequest;
use App\Http\Resources\SchoolResource;
use App\Models\School;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SchoolController extends Controller
{
    public function index(Request $request): Response
    {
        $schools = School::withCount(['users'])
            ->when($request->search, fn ($q, $s) =>
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('cct', 'like', "%{$s}%")
                  ->orWhere('city', 'like', "%{$s}%")
            )
            ->when($request->plan, fn ($q, $p) =>
                $q->where('plan', $p)
            )
            ->when($request->status !== null && $request->status !== '', fn ($q) =>
                $q->where('active', filter_var($request->status, FILTER_VALIDATE_BOOLEAN))
            )
            ->when($request->level, fn ($q, $l) =>
                $q->whereJsonContains('education_levels', $l)
            )
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('SuperAdmin/Schools/Index', [
            'schools' => SchoolResource::collection($schools),
            'filters' => $request->only(['search', 'plan', 'status', 'level']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('SuperAdmin/Schools/Create');
    }

    public function store(
        StoreSchoolRequest $request,
        CreateSchoolAction $action
    ): RedirectResponse {
        $school = $action->execute($request);

        return redirect()
            ->route('admin.schools.show', $school)
            ->with('success', "Escuela \"{$school->name}\" creada exitosamente.");
    }

    public function show(School $school): Response
    {
        $school->loadCount(['users']);

        return Inertia::render('SuperAdmin/Schools/Show', [
            'school' => new SchoolResource($school),
        ]);
    }

    public function edit(School $school): Response
    {
        return Inertia::render('SuperAdmin/Schools/Edit', [
            'school' => new SchoolResource($school),
        ]);
    }

    public function update(
        UpdateSchoolRequest $request,
        School $school,
        UpdateSchoolAction $action
    ): RedirectResponse {
        $action->execute($request, $school);

        return redirect()
            ->route('admin.schools.show', $school)
            ->with('success', "Escuela \"{$school->name}\" actualizada exitosamente.");
    }

    public function destroy(School $school): RedirectResponse
    {
        $school->delete();

        return redirect()
            ->route('admin.schools.index')
            ->with('success', "Escuela \"{$school->name}\" eliminada.");
    }

    public function toggle(
        School $school,
        ToggleSchoolStatusAction $action
    ): RedirectResponse {
        $action->execute($school);

        $status = $school->fresh()->active ? 'activada' : 'desactivada';

        return back()->with('success', "Escuela {$status} correctamente.");
    }
}
