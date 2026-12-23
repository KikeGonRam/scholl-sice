<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Group;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class AnnouncementController extends Controller
{
    /**
     * Listar comunicados
     */
    public function index(
        School $school,
        Request $request
    ): Response {
        $announcements = Announcement::query()
            ->with('author')
            ->withCount('reads')
            ->where('school_id', $school->id)
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->search, fn ($q, $s) => $q->where(fn ($q2) => $q2->where('title', 'like', "%{$s}%")
                ->orWhere('content', 'like', "%{$s}%")
            )
            )
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('School/Announcements/Index', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'announcements' => $announcements,
            'filters' => $request->only(['type', 'search']),
            'types' => [
                'general' => 'General',
                'academic' => 'Académico',
                'administrative' => 'Administrativo',
                'event' => 'Evento',
                'urgent' => 'Urgente',
            ],
        ]);
    }

    /**
     * Mostrar formulario de creación
     */
    public function create(School $school): Response
    {
        $groups = Group::query()
            ->where('school_id', $school->id)
            ->where('status', 'active')
            ->orderBy('grade')
            ->orderBy('name')
            ->get(['id', 'name', 'grade', 'education_level']);

        $schoolYear = SchoolYear::current()->first();

        return Inertia::render('School/Announcements/Create', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'groups' => $groups,
            'schoolYear' => $schoolYear,
            'types' => [
                'general' => 'General',
                'academic' => 'Académico',
                'administrative' => 'Administrativo',
                'event' => 'Evento',
                'urgent' => 'Urgente',
            ],
            'audiences' => [
                'all' => 'Todos',
                'students' => 'Alumnos',
                'teachers' => 'Docentes',
                'parents' => 'Padres de familia',
                'staff' => 'Personal administrativo',
            ],
        ]);
    }

    /**
     * Guardar comunicado
     */
    public function store(
        Request $request,
        School $school
    ): RedirectResponse {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'content' => 'required|string',
            'type' => 'required|in:general,academic,administrative,event,urgent',
            'target_audience' => 'nullable|array',
            'education_levels' => 'nullable|array',
            'group_ids' => 'nullable|array',
            'is_pinned' => 'boolean',
            'published_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after:published_at',
        ]);

        Announcement::create([
            'school_id' => $school->id,
            'author_id' => Auth::id(),
            'title' => $validated['title'],
            'content' => $validated['content'],
            'type' => $validated['type'],
            'target_audience' => $validated['target_audience'] ?? null,
            'education_levels' => $validated['education_levels'] ?? null,
            'group_ids' => $validated['group_ids'] ?? null,
            'is_pinned' => $validated['is_pinned'] ?? false,
            'is_active' => true,
            'published_at' => $validated['published_at'] ?? now(),
            'expires_at' => $this->endOfDay($validated['expires_at'] ?? null),
        ]);

        return redirect()
            ->route('school.announcements.index', $school)
            ->with('success', 'Comunicado publicado correctamente.');
    }

    /**
     * Mostrar comunicado
     */
    public function show(
        School $school,
        Announcement $announcement
    ): Response {
        $announcement->load('author')->loadCount('reads');

        return Inertia::render('School/Announcements/Show', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'announcement' => $announcement,
        ]);
    }

    /**
     * Mostrar formulario de edición
     */
    public function edit(
        School $school,
        Announcement $announcement
    ): Response {
        $groups = Group::query()
            ->where('school_id', $school->id)
            ->where('status', 'active')
            ->orderBy('grade')
            ->orderBy('name')
            ->get(['id', 'name', 'grade', 'education_level']);

        return Inertia::render('School/Announcements/Edit', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'announcement' => $announcement->load('author'),
            'groups' => $groups,
            'types' => [
                'general' => 'General',
                'academic' => 'Académico',
                'administrative' => 'Administrativo',
                'event' => 'Evento',
                'urgent' => 'Urgente',
            ],
            'audiences' => [
                'all' => 'Todos',
                'students' => 'Alumnos',
                'teachers' => 'Docentes',
                'parents' => 'Padres de familia',
                'staff' => 'Personal administrativo',
            ],
        ]);
    }

    /**
     * Actualizar comunicado
     */
    public function update(
        Request $request,
        School $school,
        Announcement $announcement
    ): RedirectResponse {
        $validated = $request->validate([
            'title' => 'required|string|max:200',
            'content' => 'required|string',
            'type' => 'required|in:general,academic,administrative,event,urgent',
            'target_audience' => 'nullable|array',
            'education_levels' => 'nullable|array',
            'group_ids' => 'nullable|array',
            'is_pinned' => 'boolean',
            'is_active' => 'boolean',
            'published_at' => 'nullable|date',
            'expires_at' => 'nullable|date|after:published_at',
        ]);

        $announcement->update([
            'title' => $validated['title'],
            'content' => $validated['content'],
            'type' => $validated['type'],
            'target_audience' => $validated['target_audience'] ?? null,
            'education_levels' => $validated['education_levels'] ?? null,
            'group_ids' => $validated['group_ids'] ?? null,
            'is_pinned' => $validated['is_pinned'] ?? false,
            'is_active' => $validated['is_active'] ?? true,
            'published_at' => $validated['published_at'] ?? $announcement->published_at,
            'expires_at' => $this->endOfDay($validated['expires_at'] ?? null),
        ]);

        return redirect()
            ->route('school.announcements.index', $school)
            ->with('success', 'Comunicado actualizado.');
    }

    /**
     * Eliminar comunicado
     */
    public function destroy(
        School $school,
        Announcement $announcement
    ): RedirectResponse {
        $announcement->delete();

        return redirect()
            ->route('school.announcements.index', $school)
            ->with('success', 'Comunicado eliminado.');
    }

    /**
     * Toggle pinned status
     */
    public function togglePin(
        School $school,
        Announcement $announcement
    ): RedirectResponse {
        $announcement->update(['is_pinned' => ! $announcement->is_pinned]);

        return back()->with('success', 'Comunicado '.($announcement->is_pinned ? 'fijado' : 'desfijado').' correctamente.');
    }

    /** El formulario pide solo el día: el aviso se ve hasta que ese día termina. */
    private function endOfDay(?string $date): ?Carbon
    {
        return $date ? Carbon::parse($date)->endOfDay() : null;
    }
}
