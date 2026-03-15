<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\Grade;
use App\Models\GradeFinal;
use App\Models\GradingConfig;
use App\Models\Group;
use App\Models\GroupSubject;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class GradeController extends Controller
{
    /**
     * Mostrar índice de calificaciones por grupo y materia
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

        $groupSubjects = collect();
        $students = collect();
        $periods = collect();
        $gradingConfig = null;

        if ($request->group_id) {
            $group = Group::with(['schoolYear'])->find($request->group_id);
            
            $groupSubjects = GroupSubject::query()
                ->with(['subject', 'teacher'])
                ->where('group_id', $request->group_id)
                ->where('status', 'active')
                ->get();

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

            $gradingConfig = GradingConfig::where('school_id', $school->id)->first();
        }

        return Inertia::render('School/Grades/Index', [
            'school'         => $school->only('id', 'name', 'slug', 'logo_url'),
            'groups'         => $groups,
            'groupSubjects'  => $groupSubjects,
            'students'       => $students,
            'periods'        => $periods,
            'gradingConfig'  => $gradingConfig,
            'selectedGroup'  => $request->group_id ? (int) $request->group_id : null,
            'selectedSubject'=> $request->subject_id ? (int) $request->subject_id : null,
            'selectedPeriod' => $request->period_id ? (int) $request->period_id : null,
        ]);
    }

    /**
     * Mostrar formulario para registrar/editar calificaciones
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

        $gradingConfig = GradingConfig::where('school_id', $school->id)->first() ?? GradingConfig::make([
            'scale_type' => 'numeric_10',
            'min_score' => 0,
            'max_score' => 10,
            'min_passing' => 6,
        ]);

        $rubrics = $school->gradeRubrics()->where('active', true)->orderBy('sort_order')->get();

        // Cargar calificaciones existentes
        $existingGrades = Grade::query()
            ->where('group_subject_id', $groupSubject->id)
            ->where('period_id', $request->period_id)
            ->get()
            ->keyBy('student_id');

        return Inertia::render('School/Grades/Edit', [
            'school'        => $school->only('id', 'name', 'slug', 'logo_url'),
            'groupSubject'  => $groupSubject,
            'students'      => $students,
            'periods'       => $periods,
            'gradingConfig' => $gradingConfig,
            'rubrics'       => $rubrics,
            'existingGrades'=> $existingGrades,
            'selectedPeriod'=> (int) $request->period_id,
        ]);
    }

    /**
     * Guardar calificaciones de un período
     */
    public function update(
        Request $request,
        School $school
    ): RedirectResponse {
        $validated = $request->validate([
            'group_subject_id' => 'required|exists:group_subject,id',
            'period_id' => 'required|exists:periods,id',
            'teacher_id' => 'nullable|exists:teachers,id',
            'grades' => 'required|array',
            'grades.*.student_id' => 'required|exists:students,id',
            'grades.*.final_score' => 'nullable|numeric|min:0|max:100',
            'grades.*.literal_grade' => 'nullable|string|max:5',
            'grades.*.rubric_scores' => 'nullable|array',
        ]);

        $groupSubject = GroupSubject::findOrFail($validated['group_subject_id']);
        $period = Period::findOrFail($validated['period_id']);

        // Verificar que el período no esté cerrado
        if ($period->grades_locked) {
            return back()->with('error', 'El período está cerrado. No se pueden modificar calificaciones.');
        }

        $gradingConfig = GradingConfig::where('school_id', $school->id)->first();
        $minPassing = $gradingConfig?->min_passing ?? 6;

        DB::transaction(function () use ($validated, $school, $minPassing) {
            foreach ($validated['grades'] as $gradeData) {
                Grade::updateOrCreate(
                    [
                        'school_id' => $school->id,
                        'student_id' => $gradeData['student_id'],
                        'group_subject_id' => $validated['group_subject_id'],
                        'period_id' => $validated['period_id'],
                    ],
                    [
                        'teacher_id' => $validated['teacher_id'] ?? null,
                        'final_score' => $gradeData['final_score'] ?? null,
                        'literal_grade' => $gradeData['literal_grade'] ?? null,
                        'is_approved' => ($gradeData['final_score'] ?? 0) >= $minPassing,
                        'rubric_scores' => $gradeData['rubric_scores'] ?? null,
                        'is_locked' => false,
                    ]
                );
            }
        });

        // Calcular calificaciones finales
        $this->calculateFinalGrades($school, $groupSubject);

        return back()->with('success', 'Calificaciones guardadas correctamente.');
    }

    /**
     * Calcular calificaciones finales de un alumno
     */
    public function calculateFinalGrades(
        School $school,
        GroupSubject $groupSubject
    ): void {
        $schoolYear = $groupSubject->group->schoolYear;
        
        $students = Student::query()
            ->whereHas('groups', fn ($q) => $q->where('group_id', $groupSubject->group_id))
            ->where('status', 'active')
            ->get();

        $periods = Period::where('school_year_id', $schoolYear->id)
            ->orderBy('number')
            ->get();

        foreach ($students as $student) {
            $periodGrades = Grade::query()
                ->where('student_id', $student->id)
                ->where('group_subject_id', $groupSubject->id)
                ->whereIn('period_id', $periods->pluck('id'))
                ->get();

            if ($periodGrades->isEmpty()) {
                continue;
            }

            $averageScore = $periodGrades->avg('final_score');
            $minPassing = 6; // TODO: obtener de grading_config

            GradeFinal::updateOrCreate(
                [
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'group_subject_id' => $groupSubject->id,
                    'school_year_id' => $schoolYear->id,
                ],
                [
                    'average_score' => round($averageScore, 2),
                    'literal_grade' => $this->getLiteralGrade($averageScore),
                    'is_approved' => $averageScore >= $minPassing,
                ]
            );
        }
    }

    /**
     * Obtener calificación literal según configuración
     */
    private function getLiteralGrade(float $score): string
    {
        if ($score >= 90) return 'A';
        if ($score >= 80) return 'B';
        if ($score >= 70) return 'C';
        if ($score >= 60) return 'D';
        return 'F';
    }

    /**
     * Mostrar reporte de calificaciones por alumno (boleta)
     */
    public function reportCard(
        School $school,
        Student $student,
        Request $request
    ): Response {
        $schoolYear = SchoolYear::current()->first();
        
        $student->load(['user', 'guardians']);

        $finalGrades = GradeFinal::query()
            ->with(['groupSubject.subject', 'groupSubject.group'])
            ->where('student_id', $student->id)
            ->where('school_year_id', $schoolYear?->id)
            ->get();

        $periods = Period::where('school_year_id', $schoolYear?->id)
            ->orderBy('number')
            ->get();

        $periodGrades = Grade::query()
            ->with(['period'])
            ->where('student_id', $student->id)
            ->whereIn('period_id', $periods->pluck('id'))
            ->get()
            ->groupBy('period_id');

        $gradingConfig = GradingConfig::where('school_id', $school->id)->first();

        return Inertia::render('School/Grades/ReportCard', [
            'school'        => $school->only('id', 'name', 'slug', 'logo_url'),
            'student'       => $student,
            'finalGrades'   => $finalGrades,
            'periods'       => $periods,
            'periodGrades'  => $periodGrades,
            'gradingConfig' => $gradingConfig,
            'schoolYear'    => $schoolYear,
        ]);
    }

    /**
     * Bloquear/desbloquear calificaciones de un período
     */
    public function toggleLock(
        School $school,
        Period $period,
        Request $request
    ): RedirectResponse {
        $period->update(['grades_locked' => !$period->grades_locked]);

        $message = $period->grades_locked 
            ? 'Período cerrado. No se pueden modificar calificaciones.'
            : 'Período abierto. Se pueden modificar calificaciones.';

        return back()->with('success', $message);
    }
}
