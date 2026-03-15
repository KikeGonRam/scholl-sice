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
                ->with('user')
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
            $attendanceStats = $students->map(function ($student) use ($school, $request) {
                $totalDays = Attendance::where('student_id', $student->id)
                    ->where('school_id', $school->id)
                    ->distinct('date')
                    ->count('date');

                $absences = Attendance::where('student_id', $student->id)
                    ->where('school_id', $school->id)
                    ->whereIn('status', ['absent', 'late', 'justified'])
                    ->count();

                $attendance = Attendance::where('student_id', $student->id)
                    ->where('school_id', $school->id)
                    ->where('status', 'present')
                    ->count();

                $percent = $totalDays > 0 ? round(($attendance / $totalDays) * 100, 2) : 100;

                return [
                    'student_id' => $student->id,
                    'student_name' => $student->full_name,
                    'total_days' => $totalDays,
                    'present' => $attendance,
                    'absent' => $absences,
                    'percent' => $percent,
                ];
            });
        }

        return Inertia::render('School/Attendance/Index', [
            'school'         => $school->only('id', 'name', 'slug', 'logo_url'),
            'groups'         => $groups,
            'students'       => $students,
            'periods'        => $periods,
            'attendanceStats'=> $attendanceStats,
            'selectedGroup'  => $request->group_id ? (int) $request->group_id : null,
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
            ->findOrFail($request->group_subject_id);

        $students = Student::query()
            ->with('user')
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
            ->where('date', $selectedDate->toDateString())
            ->get()
            ->keyBy('student_id');

        return Inertia::render('School/Attendance/Edit', [
            'school'         => $school->only('id', 'name', 'slug', 'logo_url'),
            'groupSubject'   => $groupSubject,
            'students'       => $students,
            'periods'        => $periods,
            'existingAttendance' => $existingAttendance,
            'selectedDate'   => $selectedDate->toDateString(),
            'selectedPeriod' => $request->period_id ? (int) $request->period_id : null,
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
            'group_subject_id' => 'required|exists:group_subject,id',
            'period_id' => 'nullable|exists:periods,id',
            'date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*.student_id' => 'required|exists:students,id',
            'attendance.*.status' => 'required|in:present,absent,late,justified',
            'attendance.*.notes' => 'nullable|string|max:500',
        ]);

        $groupSubject = GroupSubject::findOrFail($validated['group_subject_id']);
        $attendanceDate = Carbon::parse($validated['date']);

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
                        'date' => $attendanceDate->toDateString(),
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
            'group_id' => 'required|exists:groups,id',
            'date' => 'required|date',
            'attendance' => 'required|array',
            'attendance.*.student_id' => 'required|exists:students,id',
            'attendance.*.status' => 'required|in:present,absent,late,justified',
            'attendance.*.notes' => 'nullable|string|max:500',
        ]);

        $group = Group::findOrFail($validated['group_id']);
        $attendanceDate = Carbon::parse($validated['date']);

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
                        'date' => $attendanceDate->toDateString(),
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
            'student_id' => 'required|exists:students,id',
            'date' => 'required|date',
            'group_subject_id' => 'nullable|exists:group_subject,id',
            'notes' => 'required|string|max:500',
        ]);

        $attendance = Attendance::query()
            ->where('student_id', $validated['student_id'])
            ->where('date', $validated['date'])
            ->when($validated['group_subject_id'], fn ($q) => 
                $q->where('group_subject_id', $validated['group_subject_id'])
            )
            ->first();

        if (!$attendance) {
            // Crear registro de inasistencia justificada
            Attendance::create([
                'school_id' => $school->id,
                'student_id' => $validated['student_id'],
                'group_id' => $request->group_id,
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

        $student->load(['user', 'guardians']);

        $attendances = Attendance::query()
            ->with(['group', 'groupSubject.subject', 'period'])
            ->where('student_id', $student->id)
            ->where('school_id', $school->id)
            ->when($schoolYear, fn ($q) => 
                $q->whereHas('period', fn ($q2) => $q2->where('school_year_id', $schoolYear->id))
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
            'school'        => $school->only('id', 'name', 'slug', 'logo_url'),
            'student'       => $student,
            'attendances'   => $attendances,
            'periods'       => $periods,
            'statsByPeriod' => $statsByPeriod,
            'schoolYear'    => $schoolYear,
        ]);
    }
}
