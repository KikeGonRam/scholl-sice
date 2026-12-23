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
use App\Support\InSchool;
use App\Support\SchoolRoles;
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
            ->when(SchoolRoles::isOnlyTeacher($request->user()), fn ($q) => $q
                ->whereHas('groupSubjects', fn ($gs) => $gs->forUser($request->user())))
            ->where('status', 'active')
            ->orderBy('grade')
            ->orderBy('name')
            ->get(['id', 'name', 'grade', 'education_level']);

        $groupSubjects = collect();
        $students = collect();
        $periods = collect();
        $gradingConfig = null;
        $scores = collect();

        if ($request->group_id) {
            $group = Group::with(['schoolYear'])->find($request->group_id);

            $groupSubjects = GroupSubject::query()
                ->with(['subject', 'teacher'])
                ->forUser($request->user())
                ->where('group_id', $request->group_id)
                ->where('status', 'active')
                ->get();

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

            $gradingConfig = GradingConfig::where('school_id', $school->id)->first();

            // Con periodo elegido, su calificación; sin periodo, el promedio del ciclo.
            [$model, $column] = $request->period_id
                ? [Grade::where('period_id', $request->period_id), 'final_score']
                : [GradeFinal::query(), 'average_score'];

            $scores = $model
                ->whereIn('group_subject_id', $groupSubjects->pluck('id'))
                ->get(['student_id', 'group_subject_id', $column])
                ->groupBy('student_id')
                ->map(fn ($rows) => $rows->pluck($column, 'group_subject_id'));
        }

        return Inertia::render('School/Grades/Index', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'groups' => $groups,
            'groupSubjects' => $groupSubjects,
            'students' => $students,
            'scores' => (object) $scores->all(),
            'periods' => $periods,
            'gradingConfig' => $gradingConfig,
            'selectedGroup' => $request->group_id ? (int) $request->group_id : null,
            'selectedSubject' => $request->subject_id ? (int) $request->subject_id : null,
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

        $gradingConfig = GradingConfig::forSchool($school);

        $rubrics = $school->gradeRubrics()->where('active', true)->orderBy('sort_order')->get();

        // Cargar calificaciones existentes
        $existingGrades = Grade::query()
            ->where('group_subject_id', $groupSubject->id)
            ->where('period_id', $request->period_id)
            ->get()
            ->keyBy('student_id');

        return Inertia::render('School/Grades/Edit', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'groupSubject' => $groupSubject,
            'students' => $students,
            'periods' => $periods,
            'gradingConfig' => [
                'scale_type' => $gradingConfig->scale_type,
                'min_score' => (float) $gradingConfig->min_score,
                'max_score' => (float) $gradingConfig->max_score,
                'min_passing' => $gradingConfig->passingScore(),
            ],
            'rubrics' => $rubrics,
            'existingGrades' => $existingGrades,
            'selectedPeriod' => (int) $request->period_id,
        ]);
    }

    /**
     * Guardar calificaciones de un período
     */
    public function update(
        Request $request,
        School $school
    ): RedirectResponse {
        $gradingConfig = GradingConfig::forSchool($school);

        $validated = $request->validate([
            'group_subject_id' => ['required', InSchool::exists('group_subject')],
            'period_id' => ['required', InSchool::exists('periods')],
            'teacher_id' => ['nullable', InSchool::exists('teachers')],
            'grades' => 'required|array',
            'grades.*.student_id' => ['required', InSchool::exists('students')],
            'grades.*.final_score' => [
                'nullable', 'numeric',
                "min:{$gradingConfig->min_score}", "max:{$gradingConfig->max_score}",
            ],
            'grades.*.literal_grade' => 'nullable|string|max:5',
            'grades.*.rubric_scores' => 'nullable|array',
        ]);

        $groupSubject = GroupSubject::forUser($request->user())->findOrFail($validated['group_subject_id']);
        $period = Period::findOrFail($validated['period_id']);

        // El periodo y los alumnos deben ser los del grupo que se califica.
        abort_unless($period->school_year_id === $groupSubject->group->school_year_id, 422);
        $this->abortUnlessEnrolled($groupSubject->group_id, $validated['grades']);

        // Verificar que el período no esté cerrado
        if ($period->grades_locked) {
            return back()->with('error', 'El período está cerrado. No se pueden modificar calificaciones.');
        }

        DB::transaction(function () use ($validated, $school, $gradingConfig) {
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
                        'is_approved' => $gradingConfig->isPassing($gradeData['final_score'] ?? null),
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
        $gradingConfig = GradingConfig::forSchool($school);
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
                ->whereNotNull('final_score')
                ->get();

            if ($periodGrades->isEmpty()) {
                continue;
            }

            $averageScore = (float) $periodGrades->avg('final_score');

            GradeFinal::updateOrCreate(
                [
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'group_subject_id' => $groupSubject->id,
                    'school_year_id' => $schoolYear->id,
                ],
                [
                    'average_score' => round($averageScore, 2),
                    'literal_grade' => $gradingConfig->literalFor($averageScore),
                    'is_approved' => $gradingConfig->isPassing($averageScore),
                ]
            );
        }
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

        $gradingConfig = GradingConfig::forSchool($school);

        return Inertia::render('School/Grades/ReportCard', [
            'school' => $school->only('id', 'name', 'slug', 'logo_url'),
            'student' => $student,
            'finalGrades' => $finalGrades,
            'periods' => $periods,
            'periodGrades' => $periodGrades,
            'gradingConfig' => $gradingConfig,
            'schoolYear' => $schoolYear,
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
        $period->update(['grades_locked' => ! $period->grades_locked]);

        $message = $period->grades_locked
            ? 'Período cerrado. No se pueden modificar calificaciones.'
            : 'Período abierto. Se pueden modificar calificaciones.';

        return back()->with('success', $message);
    }
}
