<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Grade;
use App\Models\GradeFinal;
use App\Models\Group;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Schedule;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class RoleDashboardController extends Controller
{
    /**
     * Dashboard para School Admin (director/administrador)
     */
    public function schoolAdmin(School $school, Request $request): Response
    {
        $schoolYear = SchoolYear::current()->first();

        // Estadísticas generales
        $stats = [
            'students' => [
                'total' => Student::where('school_id', $school->id)->count(),
                'active' => Student::where('school_id', $school->id)->where('status', 'active')->count(),
            ],
            'teachers' => [
                'total' => Teacher::where('school_id', $school->id)->count(),
                'active' => Teacher::where('school_id', $school->id)->where('status', 'active')->count(),
            ],
            'groups' => Group::where('school_id', $school->id)->where('status', 'active')->count(),
            'subjects' => Subject::where('school_id', $school->id)->count(),
        ];

        // Finanzas
        $finance = [
            'pending' => Invoice::where('school_id', $school->id)
                ->pending()
                ->sum(DB::raw('total - paid_amount')),
            'collected' => Payment::where('school_id', $school->id)
                ->whereYear('paid_at', now()->year)
                ->whereMonth('paid_at', now()->month)
                ->sum('amount'),
        ];

        // Asistencia promedio
        $attendanceAvg = Attendance::where('school_id', $school->id)
            ->where('date', '>=', now()->startOfMonth())
            ->selectRaw('ROUND(AVG(CASE WHEN status = "present" THEN 1 ELSE 0 END) * 100, 2) as avg')
            ->value('avg') ?? 0;

        // Grupos sin tutor asignado
        $groupsWithoutTutor = Group::where('school_id', $school->id)
            ->whereNull('tutor_teacher_id')
            ->count();

        // Docentes sin materias asignadas
        $teachersWithoutSubjects = Teacher::where('school_id', $school->id)
            ->where('status', 'active')
            ->whereDoesntHave('subjects')
            ->count();

        return Inertia::render('School/Dashboards/SchoolAdmin', [
            'school' => $school->only(['id', 'name', 'slug', 'logo_url', 'email', 'phone']),
            'schoolYear' => $schoolYear?->only(['id', 'name', 'status']),
            'stats' => $stats,
            'finance' => $finance,
            'attendanceAvg' => round((float) $attendanceAvg, 1),
            'alerts' => [
                'groupsWithoutTutor' => $groupsWithoutTutor,
                'teachersWithoutSubjects' => $teachersWithoutSubjects,
            ],
        ]);
    }

    /**
     * Dashboard para Teacher (docente)
     */
    public function teacher(School $school, Request $request): Response
    {
        $user = $request->user();
        $schoolYear = SchoolYear::current()->first();

        // Obtener teacher del usuario
        $teacher = Teacher::where('user_id', $user->id)
            ->where('school_id', $school->id)
            ->first();

        if (! $teacher) {
            abort(403, 'Usuario no tiene perfil de docente');
        }

        // Grupos donde imparte clases
        $groups = Group::where('school_id', $school->id)
            ->where('status', 'active')
            ->whereHas('groupSubjects', function ($q) use ($teacher) {
                $q->where('teacher_id', $teacher->id);
            })
            ->withCount(['students'])
            ->get();

        // Materias asignadas
        $subjects = $teacher->subjects()
            ->where('subjects.school_id', $school->id)
            ->get();

        // Horario de hoy
        $todaySchedule = Schedule::with(['subject:id,name', 'group:id,name,grade'])
            ->active()
            ->where('teacher_id', $teacher->id)
            ->where('day_of_week', strtolower(now()->englishDayOfWeek))
            ->orderBy('start_time')
            ->get()
            ->map(fn (Schedule $s) => [
                'subject' => $s->subject?->name,
                'group' => trim("{$s->group?->grade} {$s->group?->name}"),
                'start_time' => $s->start_time,
                'end_time' => $s->end_time,
                'classroom' => $s->classroom,
            ]);

        // Tareas pendientes (calificaciones por capturar)
        $pendingGrades = Grade::where('teacher_id', $teacher->id)
            ->where('is_locked', false)
            ->whereNull('final_score')
            ->count();

        // Asistencias de hoy
        $todayAttendance = Attendance::where('school_id', $school->id)
            ->where('date', today())
            ->count();

        return Inertia::render('School/Dashboards/Teacher', [
            'school' => $school->only(['id', 'name', 'slug']),
            'teacher' => $teacher->only(['id', 'first_name', 'last_name', 'specialty']),
            'schoolYear' => $schoolYear?->only(['id', 'name']),
            'groups' => $groups->map(fn ($g) => [
                'id' => $g->id,
                'name' => $g->name,
                'grade' => $g->grade,
                'students_count' => $g->students_count,
            ]),
            'subjects' => $subjects->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'code' => $s->code,
            ]),
            'todaySchedule' => $todaySchedule,
            'pendingGrades' => $pendingGrades,
            'todayAttendance' => $todayAttendance,
        ]);
    }

    /**
     * Dashboard para Cashier (cajero/cobranza)
     */
    public function cashier(School $school, Request $request): Response
    {
        $schoolYear = SchoolYear::current()->first();

        // Finanzas del mes
        $currentMonth = now()->month;
        $currentYear = now()->year;

        $monthlyStats = [
            'expected' => Invoice::where('school_id', $school->id)
                ->whereYear('due_date', $currentYear)
                ->whereMonth('due_date', $currentMonth)
                ->where('status', '!=', 'cancelled')
                ->sum('total'),
            'collected' => Payment::where('school_id', $school->id)
                ->whereYear('paid_at', $currentYear)
                ->whereMonth('paid_at', $currentMonth)
                ->sum('amount'),
            'pending' => Invoice::where('school_id', $school->id)
                ->whereYear('due_date', $currentYear)
                ->whereMonth('due_date', $currentMonth)
                ->pending()
                ->sum(DB::raw('total - paid_amount')),
        ];

        // Pagos de hoy
        $todayPayments = Payment::where('school_id', $school->id)
            ->whereDate('paid_at', today())
            ->sum('amount');

        // Facturas vencidas
        $overdueInvoices = Invoice::where('school_id', $school->id)
            ->where('status', 'overdue')
            ->count();

        // Últimos pagos registrados
        $recentPayments = Payment::with(['invoice.student'])
            ->where('school_id', $school->id)
            ->orderByDesc('paid_at')
            ->limit(10)
            ->get();

        // Conceptos más frecuentes
        $topConcepts = DB::table('invoices')
            ->join('fee_concepts', 'invoices.fee_concept_id', '=', 'fee_concepts.id')
            ->where('invoices.school_id', $school->id)
            ->select('fee_concepts.name', DB::raw('COUNT(*) as count'), DB::raw('SUM(invoices.total) as total'))
            ->groupBy('fee_concepts.id', 'fee_concepts.name')
            ->orderByDesc('count')
            ->limit(5)
            ->get();

        return Inertia::render('School/Dashboards/Cashier', [
            'school' => $school->only(['id', 'name', 'slug']),
            'schoolYear' => $schoolYear?->only(['id', 'name']),
            'monthlyStats' => $monthlyStats,
            'todayPayments' => $todayPayments,
            'overdueInvoices' => $overdueInvoices,
            'recentPayments' => $recentPayments->map(fn ($p) => [
                'id' => $p->id,
                'amount' => $p->amount,
                'student_name' => $p->invoice?->student?->full_name ?? 'N/A',
                'paid_at' => $p->paid_at,
                'receipt_number' => $p->receipt_number,
            ]),
            'topConcepts' => $topConcepts,
        ]);
    }

    /**
     * Dashboard para Coordinator (coordinador académico)
     */
    public function coordinator(School $school, Request $request): Response
    {
        $schoolYear = SchoolYear::current()->first();

        // Estadísticas académicas
        $totalGroups = Group::where('school_id', $school->id)->where('status', 'active')->count();
        $totalSubjects = Subject::where('school_id', $school->id)->count();
        $totalStudents = Student::where('school_id', $school->id)->where('status', 'active')->count();

        // Promedio general por grupo
        $groupAverages = Group::where('school_id', $school->id)
            ->where('status', 'active')
            ->where('school_year_id', $schoolYear?->id)
            ->withCount(['students'])
            ->get()
            ->map(function ($group) {
                $avg = GradeFinal::whereHas('groupSubject', function ($q) use ($group) {
                    $q->where('group_id', $group->id);
                })->avg('average_score');

                return [
                    'id' => $group->id,
                    'name' => $group->name,
                    'grade' => $group->grade,
                    'students_count' => $group->students_count,
                    'average' => $avg ? round($avg, 2) : null,
                ];
            });

        // Materias con mayor índice de reprobación
        $failingSubjects = DB::table('grade_finals')
            ->join('group_subject', 'grade_finals.group_subject_id', '=', 'group_subject.id')
            ->join('subjects', 'group_subject.subject_id', '=', 'subjects.id')
            ->where('grade_finals.school_id', $school->id)
            ->where('grade_finals.school_year_id', $schoolYear?->id)
            ->select('subjects.name', 'subjects.code',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN grade_finals.is_approved = 0 THEN 1 ELSE 0 END) as failed'),
                DB::raw('ROUND(AVG(grade_finals.average_score), 2) as avg_score'))
            ->groupBy('subjects.id', 'subjects.name', 'subjects.code')
            ->havingRaw('failed > 0')
            ->orderByDesc('failed')
            ->limit(10)
            ->get();

        // Asistencia promedio por nivel
        $attendanceByLevel = Attendance::where('attendances.school_id', $school->id)
            ->join('students', 'attendances.student_id', '=', 'students.id')
            ->select('students.education_level',
                DB::raw('ROUND(AVG(CASE WHEN attendances.status = "present" THEN 1 ELSE 0 END) * 100, 2) as avg'))
            ->groupBy('students.education_level')
            ->get();

        return Inertia::render('School/Dashboards/Coordinator', [
            'school' => $school->only(['id', 'name', 'slug']),
            'schoolYear' => $schoolYear?->only(['id', 'name']),
            'stats' => [
                'groups' => $totalGroups,
                'subjects' => $totalSubjects,
                'students' => $totalStudents,
            ],
            'groupAverages' => $groupAverages,
            'failingSubjects' => $failingSubjects,
            'attendanceByLevel' => $attendanceByLevel,
        ]);
    }

    /**
     * Dashboard para Secretary (secretaria escolar)
     */
    public function secretary(School $school, Request $request): Response
    {
        $schoolYear = SchoolYear::current()->first();

        // Estudiantes nuevos este mes
        $newStudents = Student::where('school_id', $school->id)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();

        // Trámites pendientes (simulado - podría ser una tabla de tickets)
        $pendingProcedures = 0;

        // Documentos por generar (boletas, constancias)
        $studentsWithoutGrades = Student::where('school_id', $school->id)
            ->where('status', 'active')
            ->whereDoesntHave('gradeFinals', function ($q) use ($schoolYear) {
                $q->where('school_year_id', $schoolYear?->id);
            })
            ->count();

        // Grupos activos
        $activeGroups = Group::where('school_id', $school->id)
            ->where('status', 'active')
            ->where('school_year_id', $schoolYear?->id)
            ->count();

        // Últimos estudiantes registrados
        $recentStudents = Student::where('school_id', $school->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['id', 'first_name', 'last_name', 'enrollment_number', 'grade', 'group', 'created_at']);

        return Inertia::render('School/Dashboards/Secretary', [
            'school' => $school->only(['id', 'name', 'slug']),
            'schoolYear' => $schoolYear?->only(['id', 'name']),
            'stats' => [
                'newStudents' => $newStudents,
                'pendingProcedures' => $pendingProcedures,
                'studentsWithoutGrades' => $studentsWithoutGrades,
                'activeGroups' => $activeGroups,
            ],
            'recentStudents' => $recentStudents->map(fn ($s) => [
                'id' => $s->id,
                'full_name' => $s->full_name,
                'enrollment_number' => $s->enrollment_number,
                'grade' => $s->grade,
                'group' => $s->group,
                'created_at' => $s->created_at,
            ]),
        ]);
    }

    /**
     * Dashboard para Prefect (prefecto - asistencias)
     */
    public function prefect(School $school, Request $request): Response
    {
        $schoolYear = SchoolYear::current()->first();

        // Asistencias de hoy
        $todayAttendance = Attendance::where('school_id', $school->id)
            ->where('date', today())
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        // Estudiantes con faltas injustificadas este mes
        $studentsWithAbsences = DB::table('attendances')
            ->join('students', 'attendances.student_id', '=', 'students.id')
            ->where('attendances.school_id', $school->id)
            ->where('attendances.status', 'absent')
            ->where('attendances.date', '>=', now()->startOfMonth())
            ->select('students.id', 'students.first_name', 'students.last_name', 'students.grade', 'students.group',
                DB::raw('COUNT(*) as absences'))
            ->groupBy('students.id', 'students.first_name', 'students.last_name', 'students.grade', 'students.group')
            ->havingRaw('absences >= 3')
            ->orderByDesc('absences')
            ->limit(10)
            ->get();

        // Asistencia promedio por grupo
        $attendanceByGroup = Attendance::where('attendances.school_id', $school->id)
            ->join('students', 'attendances.student_id', '=', 'students.id')
            ->join('group_student', 'students.id', '=', 'group_student.student_id')
            ->where('attendances.date', '>=', now()->startOfMonth())
            ->select('group_student.group_id',
                DB::raw('ROUND(AVG(CASE WHEN attendances.status = "present" THEN 1 ELSE 0 END) * 100, 2) as avg'))
            ->groupBy('group_student.group_id')
            ->get();

        // Total de asistencias registradas hoy
        $todayTotal = $todayAttendance->sum(fn ($v) => $v);
        $todayPresent = $todayAttendance['present'] ?? 0;
        $todayAbsent = $todayAttendance['absent'] ?? 0;
        $todayLate = $todayAttendance['late'] ?? 0;

        return Inertia::render('School/Dashboards/Prefect', [
            'school' => $school->only(['id', 'name', 'slug']),
            'schoolYear' => $schoolYear?->only(['id', 'name']),
            'todayStats' => [
                'total' => $todayTotal,
                'present' => $todayPresent,
                'absent' => $todayAbsent,
                'late' => $todayLate,
            ],
            'studentsWithAbsences' => $studentsWithAbsences->map(fn ($s) => [
                'id' => $s->id,
                'full_name' => $s->first_name.' '.$s->last_name,
                'grade' => $s->grade,
                'group' => $s->group,
                'absences' => $s->absences,
            ]),
            'attendanceByGroup' => $attendanceByGroup,
        ]);
    }

    /**
     * Dashboard para Counselor (orientador)
     */
    public function counselor(School $school, Request $request): Response
    {
        $schoolYear = SchoolYear::current()->first();

        // Estudiantes con bajo rendimiento académico
        $lowPerformers = DB::table('grade_finals')
            ->join('students', 'grade_finals.student_id', '=', 'students.id')
            ->where('grade_finals.school_id', $school->id)
            ->where('grade_finals.school_year_id', $schoolYear?->id)
            ->select('students.id', 'students.first_name', 'students.last_name', 'students.grade', 'students.group',
                DB::raw('AVG(grade_finals.average_score) as avg_score'),
                DB::raw('COUNT(*) as subjects'))
            ->groupBy('students.id', 'students.first_name', 'students.last_name', 'students.grade', 'students.group')
            ->havingRaw('avg_score < 7')
            ->orderBy('avg_score')
            ->limit(10)
            ->get();

        // Estudiantes con problemas de asistencia
        $attendanceIssues = DB::table('attendances')
            ->join('students', 'attendances.student_id', '=', 'students.id')
            ->where('attendances.school_id', $school->id)
            ->where('attendances.date', '>=', now()->subMonth())
            ->select('students.id', 'students.first_name', 'students.last_name', 'students.grade', 'students.group',
                DB::raw('COUNT(*) as total_days'),
                DB::raw('SUM(CASE WHEN attendances.status IN ("absent", "justified") THEN 1 ELSE 0 END) as absences'))
            ->groupBy('students.id', 'students.first_name', 'students.last_name', 'students.grade', 'students.group')
            ->havingRaw('absences >= 5')
            ->orderByDesc('absences')
            ->limit(10)
            ->get();

        // Estadísticas generales
        $totalStudents = Student::where('school_id', $school->id)->where('status', 'active')->count();
        $avgAttendance = Attendance::where('school_id', $school->id)
            ->where('date', '>=', now()->startOfMonth())
            ->avg(DB::raw('CASE WHEN status = "present" THEN 1 ELSE 0 END')) * 100;

        return Inertia::render('School/Dashboards/Counselor', [
            'school' => $school->only(['id', 'name', 'slug']),
            'schoolYear' => $schoolYear?->only(['id', 'name']),
            'stats' => [
                'totalStudents' => $totalStudents,
                'avgAttendance' => round((float) $avgAttendance, 1),
            ],
            'lowPerformers' => $lowPerformers->map(fn ($s) => [
                'id' => $s->id,
                'full_name' => $s->first_name.' '.$s->last_name,
                'grade' => $s->grade,
                'group' => $s->group,
                'avg_score' => round($s->avg_score, 2),
                'subjects' => $s->subjects,
            ]),
            'attendanceIssues' => $attendanceIssues->map(fn ($s) => [
                'id' => $s->id,
                'full_name' => $s->first_name.' '.$s->last_name,
                'grade' => $s->grade,
                'group' => $s->group,
                'absences' => $s->absences,
                'total_days' => $s->total_days,
            ]),
        ]);
    }
}
