<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Group;
use App\Models\GroupSubject;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Support\InSchool;
use App\Support\SchoolRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    /**
     * Mostrar índice de asistencias
     */
    public function index(
        School $school,
        Request $request
    ): Response {
        $schoolYear = SchoolYear::current()->first();

        $groups = Group::query()
            ->where('school_id', $school->id)
            ->when($schoolYear, fn ($q) => $q->where('school_year_id', $schoolYear->id))
            ->when(SchoolRoles::isOnlyTeacher($request->user()), fn ($q) => $q
                ->whereHas('groupSubjects', fn ($gs) => $gs->forUser($request->user())))
            ->where('status', 'active')
            ->orderBy('grade')
            ->orderBy('name')
            ->get(['id', 'name', 'grade', 'education_level']);

        $students = collect();
        $periods = collect();
        $attendanceStats = collect();

        if ($request->group_id) {
            $group = Group::find($request->group_id);

            $students = Student::query()
                ->whereHas('groups', fn ($q) => $q->where('group_id', $request->group_id))
                ->where('status', 'active')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get();

            $periods = Period::query()
                ->where('school_year_id', $group?->school_year_id)
                ->orderBy('number')
                ->get();

            // Estadísticas de asistencia por alumno
            $counts = Attendance::query()
                ->whereIn('student_id', $students->pluck('id'))
                ->selectRaw('student_id, status, COUNT(*) as total')
                ->groupBy('student_id', 'status')
                ->get()
                ->groupBy('student_id');

            $attendanceStats = $students->map(function (Student $student) use ($counts) {
                $byStatus = $counts->get($student->id, collect())->pluck('total', 'status');
                $total = (int) $byStatus->sum();

                return [
                    'student_id' => $student->id,
                    'student_name' => $student->full_name,
                    'total_days' => $total,
                    'present' => (int) $byStatus->get('present', 0),
                    'absent' => (int) $byStatus->get('absent', 0),
                    'percent' => $total > 0
                        ? round($byStatus->get('present', 0) / $total * 100, 1)
                        : 100,
                ];
            });
        }

        return Inertia::render('School/Attendance/Index', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'groups' => $groups,
            'students' => $students,
            'periods' => $periods,
            'attendanceStats' => $attendanceStats,
            'selectedGroup' => $request->group_id ? (int) $request->group_id : null,
        ]);
    }

    /**
     * Mostrar formulario para registrar asistencia por grupo/materia
     */
    public function edit(
        School $school,
        Request $request
    ): Response {
        $groupSubject = GroupSubject::with(['group.schoolYear', 'subject', 'teacher'])
            ->forUser($request->user())
            ->findOrFail($request->group_subject_id);

        $students = Student::query()
            ->whereHas('groups', fn ($q) => $q->where('group_id', $groupSubject->group_id))
            ->where('status', 'active')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $periods = Period::query()
            ->where('school_year_id', $groupSubject->group->school_year_id)
            ->orderBy('number')
            ->get();

        // Fecha seleccionada (hoy por defecto)
        $selectedDate = $request->date ? Carbon::parse($request->date) : Carbon::today();

        // Cargar asistencias existentes
        $existingAttendance = Attendance::query()
            ->where('group_subject_id', $groupSubject->id)
            ->whereDate('date', $selectedDate)
            ->get()
            ->keyBy('student_id');

        return Inertia::render('School/Attendance/Edit', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'groupSubject' => $groupSubject,
            'students' => $students,
            'periods' => $periods,
            'existingAttendance' => $existingAttendance,
            'selectedDate' => $selectedDate->toDateString(),
            // Sin periodo elegido se usa el que incluye la fecha.
            'selectedPeriod' => $request->period_id
                ? (int) $request->period_id
                : $periods->first(fn (Period $p) => $selectedDate->between($p->start_date, $p->end_date))?->id,
        ]);
    }

    /**
     * Guardar asistencia de un día
     */
    public function update(
        Request $request,
        School $school
    ): RedirectResponse {
        $validated = $request->validate([
            'group_subject_id' => ['required', InSchool::exists('group_subject')],
            'period_id' => ['nullable', InSchool::exists('periods')],
            'date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*.student_id' => ['required', InSchool::exists('students')],
            'attendance.*.status' => 'required|in:present,absent,late,justified',
            'attendance.*.notes' => 'nullable|string|max:500',
        ]);

        $groupSubject = GroupSubject::forUser($request->user())->findOrFail($validated['group_subject_id']);
        $this->abortUnlessEnrolled($groupSubject->group_id, $validated['attendance']);
        $attendanceDate = Carbon::parse($validated['date'])->startOfDay();

        // Verificar que la fecha no sea futura
        if ($attendanceDate->isFuture()) {
            return back()->with('error', 'No se puede registrar asistencia para una fecha futura.');
        }

        DB::transaction(function () use ($validated, $school, $groupSubject, $attendanceDate) {
            foreach ($validated['attendance'] as $attendanceData) {
                Attendance::updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'student_id' => $attendanceData['student_id'],
                        'group_subject_id' => $groupSubject->id,
                        'date' => $attendanceDate,
                    ],
                    [
                        'group_id' => $groupSubject->group_id,
                        'period_id' => $validated['period_id'] ?? null,
                        'status' => $attendanceData['status'],
                        'notes' => $attendanceData['notes'] ?? null,
                    ]
                );
            }
        });

        return back()->with('success', 'Asistencia registrada correctamente.');
    }

    /**
     * Registrar asistencia masiva por grupo (todas las materias)
     */
    public function storeBulk(
        Request $request,
        School $school
    ): RedirectResponse {
        $validated = $request->validate([
            'group_id' => ['required', InSchool::exists('groups')],
            'date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*.student_id' => ['required', InSchool::exists('students')],
            'attendance.*.status' => 'required|in:present,absent,late,justified',
            'attendance.*.notes' => 'nullable|string|max:500',
        ]);

        $group = Group::findOrFail($validated['group_id']);

        // Un docente solo pasa lista en los grupos donde da clase.
        abort_if(
            SchoolRoles::isOnlyTeacher($request->user())
            && ! $group->groupSubjects()->forUser($request->user())->exists(),
            404
        );

        $this->abortUnlessEnrolled($group->id, $validated['attendance']);
        $attendanceDate = Carbon::parse($validated['date'])->startOfDay();

        if ($attendanceDate->isFuture()) {
            return back()->with('error', 'No se puede registrar asistencia para una fecha futura.');
        }

        DB::transaction(function () use ($validated, $school, $group, $attendanceDate) {
            foreach ($validated['attendance'] as $attendanceData) {
                Attendance::updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'student_id' => $attendanceData['student_id'],
                        'group_id' => $group->id,
                        // Lista general del día; no pisa la de cada materia.
                        'group_subject_id' => null,
                        'date' => $attendanceDate,
                    ],
                    [
                        'status' => $attendanceData['status'],
                        'notes' => $attendanceData['notes'] ?? null,
                    ]
                );
            }
        });

        return back()->with('success', 'Asistencia del grupo registrada correctamente.');
    }

    /**
     * Justificar inasistencia
     */
    public function justify(
        School $school,
        Request $request
    ): RedirectResponse {
        $validated = $request->validate([
            'student_id' => ['required', InSchool::exists('students')],
            'date' => 'required|date',
            'group_id' => ['nullable', InSchool::exists('groups')],
            'group_subject_id' => ['nullable', InSchool::exists('group_subject')],
            'notes' => 'required|string|max:500',
        ]);

        $attendance = Attendance::query()
            ->where('student_id', $validated['student_id'])
            ->whereDate('date', $validated['date'])
            ->when($validated['group_subject_id'] ?? null, fn ($q) => $q->where('group_subject_id', $validated['group_subject_id'])
            )
            ->first();

        if (! $attendance) {
            // Crear registro de inasistencia justificada
            Attendance::create([
                'school_id' => $school->id,
                'student_id' => $validated['student_id'],
                'group_id' => $validated['group_id']
                    ?? GroupSubject::find($validated['group_subject_id'] ?? null)?->group_id
                    ?? Student::findOrFail($validated['student_id'])->groups()->latest('groups.id')->value('groups.id'),
                'group_subject_id' => $validated['group_subject_id'] ?? null,
                'date' => $validated['date'],
                'status' => 'justified',
                'notes' => $validated['notes'],
            ]);
        } else {
            $attendance->update([
                'status' => 'justified',
                'notes' => $validated['notes'],
            ]);
        }

        return back()->with('success', 'Inasistencia justificada correctamente.');
    }

    /**
     * Reporte de asistencias por alumno
     */
    public function report(
        School $school,
        Student $student,
        Request $request
    ): Response {
        $schoolYear = SchoolYear::current()->first();

        $attendances = Attendance::query()
            ->with(['group', 'groupSubject.subject', 'period'])
            ->where('student_id', $student->id)
            ->where('school_id', $school->id)
            ->when($schoolYear, fn ($q) => $q->whereHas('period', fn ($q2) => $q2->where('school_year_id', $schoolYear->id))
            )
            ->orderByDesc('date')
            ->get();

        // Estadísticas por período
        $periods = Period::where('school_year_id', $schoolYear?->id)
            ->orderBy('number')
            ->get();

        $statsByPeriod = $periods->map(function ($period) use ($student, $school) {
            $total = Attendance::where('student_id', $student->id)
                ->where('school_id', $school->id)
                ->where('period_id', $period->id)
                ->count();

            $present = Attendance::where('student_id', $student->id)
                ->where('school_id', $school->id)
                ->where('period_id', $period->id)
                ->where('status', 'present')
                ->count();

            $absent = Attendance::where('student_id', $student->id)
                ->where('school_id', $school->id)
                ->where('period_id', $period->id)
                ->whereIn('status', ['absent', 'late', 'justified'])
                ->count();

            $percent = $total > 0 ? round(($present / $total) * 100, 2) : 100;

            return [
                'period_id' => $period->id,
                'period_name' => $period->name,
                'total' => $total,
                'present' => $present,
                'absent' => $absent,
                'percent' => $percent,
            ];
        });

        return Inertia::render('School/Attendance/Report', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'student' => $student,
            'attendances' => $attendances,
            'periods' => $periods,
            'statsByPeriod' => $statsByPeriod,
            'schoolYear' => $schoolYear,
        ]);
    }
}
