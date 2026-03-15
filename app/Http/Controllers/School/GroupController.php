<?php

namespace App\Http\Controllers\School;

use App\Domain\Academic\Actions\CreateGroupAction;
use App\Domain\Academic\Actions\UpdateGroupAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreGroupRequest;
use App\Http\Requests\UpdateGroupRequest;
use App\Http\Resources\GroupResource;
use App\Models\Group;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GroupController extends Controller
{
    public function index(School $school, Request $request): Response
    {
        $groups = Group::query()
            ->with(['schoolYear', 'tutorTeacher'])
            ->withCount(['students', 'subjects'])
            ->when($request->search, fn ($q, $s) =>
                $q->where(fn ($q2) =>
                    $q2->where('name', 'like', "%{$s}%")
                        ->orWhere('grade', 'like', "%{$s}%")
                )
            )
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->level, fn ($q, $v) => $q->where('education_level', $v))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('School/Groups/Index', [
            'school'   => $school->only('id', 'name', 'slug', 'logo_url'),
            'groups'   => GroupResource::collection($groups),
            'filters'  => $request->only(['search', 'status', 'level']),
            'stats'    => [
                'total'  => Group::count(),
                'active' => Group::where('status', 'active')->count(),
            ],
        ]);
    }

    public function create(School $school): Response
    {
        return Inertia::render('School/Groups/Create', [
            'school'       => $school->only('id', 'name', 'slug'),
            'school_years' => SchoolYear::select('id', 'name')
                                ->orderByDesc('start_date')
                                ->get(),
            'teachers'     => Teacher::active()
                                ->orderBy('first_name')
                                ->orderBy('last_name')
                                ->get(['id', 'first_name', 'last_name']),
        ]);
    }

    public function store(
        StoreGroupRequest $request,
        School $school,
        CreateGroupAction $action
    ): RedirectResponse
    {
        $group = $action->execute($request, $school);

        return redirect()
            ->route('school.groups.show', [$school, $group])
            ->with('success', "Grupo \"{$group->display_name}\" creado.");
    }

    public function show(School $school, Group $group): Response
    {
        $group->load(['schoolYear', 'tutorTeacher'])
            ->loadCount(['students', 'subjects']);

        return Inertia::render('School/Groups/Show', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'group'  => new GroupResource($group),
        ]);
    }

    public function edit(School $school, Group $group): Response
    {
        return Inertia::render('School/Groups/Edit', [
            'school'       => $school->only('id', 'name', 'slug'),
            'group'        => new GroupResource($group->load(['schoolYear', 'tutorTeacher'])),
            'school_years' => SchoolYear::select('id', 'name')
                                ->orderByDesc('start_date')
                                ->get(),
            'teachers'     => Teacher::active()
                                ->orderBy('first_name')
                                ->orderBy('last_name')
                                ->get(['id', 'first_name', 'last_name']),
        ]);
    }

    public function update(
        UpdateGroupRequest $request,
        School $school,
        Group $group,
        UpdateGroupAction $action
    ): RedirectResponse
    {
        $updated = $action->execute($request, $group);

        return redirect()
            ->route('school.groups.show', [$school, $updated])
            ->with('success', 'Grupo actualizado.');
    }

    public function destroy(School $school, Group $group): RedirectResponse
    {
        $group->delete();

        return redirect()
            ->route('school.groups.index', $school)
            ->with('success', 'Grupo eliminado.');
    }
}
