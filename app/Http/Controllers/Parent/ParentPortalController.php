<?php

namespace App\Http\Controllers\Parent;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\GradeFinal;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\SchoolYear;
use App\Models\Student;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ParentPortalController extends Controller
{
    /**
     * Obtener estudiantes vinculados al padre/tutor
     */
    private function students(Request $request)
    {
        $user = $request->user();
        
        return Student::whereHas('guardians', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })
        ->with(['school', 'user'])
        ->get();
    }

    /**
     * Dashboard del padre/tutor
     */
    public function dashboard(Request $request): Response
    {
        $students = $this->students($request);
        
        $schoolYear = SchoolYear::current()->first();

        // Resumen por estudiante
        $studentsData = $students->map(function ($student) use ($schoolYear) {
            // Calificaciones
            $finals = GradeFinal::where('student_id', $student->id)
                ->where('school_year_id', $schoolYear?->id)
                ->get();

            $avgScore = $finals->whereNotNull('average_score')->avg('average_score');

            // Asistencia del mes
            $attendanceStats = Attendance::where('student_id', $student->id)
                ->where('date', '>=', now()->startOfMonth())
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status');

            // Adeudo
            $totalDebt = Invoice::where('student_id', $student->id)
                ->whereIn('status', ['pending', 'overdue'])
                ->sum(\DB::raw('total - paid_amount'));

            return [
                'student' => $student->only([
                    'id', 'first_name', 'last_name', 'enrollment_number',
                    'grade', 'group', 'education_level', 'photo',
                ]),
                'school' => $student->school->only(['id', 'name', 'slug', 'logo_url']),
                'avgScore' => $avgScore ? round($avgScore, 2) : null,
                'approvedCount' => $finals->where('is_approved', true)->count(),
                'totalSubjects' => $finals->count(),
                'attendanceStats' => $attendanceStats,
                'totalDebt' => $totalDebt,
            ];
        });

        // Anuncios recientes de las escuelas de los estudiantes
        $schoolIds = $students->pluck('school_id')->unique();
        $announcements = Announcement::whereIn('school_id', $schoolIds)
            ->where('is_active', true)
            ->published()
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->limit(5)
            ->get(['id', 'school_id', 'title', 'type', 'published_at']);

        return Inertia::render('Parent/Dashboard', [
            'students' => $studentsData,
            'announcements' => $announcements,
            'schoolYear' => $schoolYear?->only(['id', 'name']),
        ]);
    }

    /**
     * Calificaciones de un estudiante
     */
    public function grades(Request $request, Student $student): Response
    {
        $user = $request->user();
        
        // Verificar que el usuario es tutor del estudiante
        $isGuardian = Guardian::where('user_id', $user->id)
            ->where('student_id', $student->id)
            ->exists();

        abort_unless($isGuardian, 403);

        $schoolYear = SchoolYear::current()->first();

        $finals = GradeFinal::where('student_id', $student->id)
            ->where('school_year_id', $schoolYear?->id)
            ->with(['groupSubject.subject'])
            ->get();

        return Inertia::render('Parent/StudentGrades', [
            'student' => $student->only([
                'id', 'first_name', 'last_name', 'enrollment_number',
                'grade', 'group', 'education_level',
            ]),
            'finals' => $finals,
            'schoolYear' => $schoolYear?->only(['id', 'name']),
        ]);
    }

    /**
     * Asistencias de un estudiante
     */
    public function attendance(Request $request, Student $student): Response
    {
        $user = $request->user();
        
        $isGuardian = Guardian::where('user_id', $user->id)
            ->where('student_id', $student->id)
            ->exists();

        abort_unless($isGuardian, 403);

        $records = Attendance::where('student_id', $student->id)
            ->with(['groupSubject.subject'])
            ->orderByDesc('date')
            ->paginate(30);

        $stats = Attendance::where('student_id', $student->id)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        return Inertia::render('Parent/StudentAttendance', [
            'student' => $student->only([
                'id', 'first_name', 'last_name', 'enrollment_number',
            ]),
            'records' => $records,
            'stats' => $stats,
        ]);
    }

    /**
     * Estado de cuenta de un estudiante
     */
    public function finance(Request $request, Student $student): Response
    {
        $user = $request->user();
        
        $isGuardian = Guardian::where('user_id', $user->id)
            ->where('student_id', $student->id)
            ->exists();

        abort_unless($isGuardian, 403);

        $invoices = Invoice::where('student_id', $student->id)
            ->with(['feeConcept', 'payments'])
            ->orderByDesc('due_date')
            ->paginate(15);

        $totals = Invoice::where('student_id', $student->id)
            ->selectRaw('
                SUM(total) AS total_charged,
                SUM(paid_amount) AS total_paid,
                SUM(total - paid_amount) AS total_balance
            ')
            ->first();

        return Inertia::render('Parent/StudentFinance', [
            'student' => $student->only([
                'id', 'first_name', 'last_name', 'enrollment_number',
            ]),
            'invoices' => $invoices,
            'totals' => $totals,
        ]);
    }

    /**
     * Anuncios de la escuela
     */
    public function announcements(Request $request): Response
    {
        $students = $this->students($request);
        $schoolIds = $students->pluck('school_id')->unique();

        $announcements = Announcement::whereIn('school_id', $schoolIds)
            ->where('is_active', true)
            ->published()
            ->with(['author'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('published_at')
            ->paginate(15);

        return Inertia::render('Parent/Announcements', [
            'announcements' => $announcements,
        ]);
    }
}
