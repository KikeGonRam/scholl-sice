<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\GradeFinal;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    /**
     * Mostrar vista previa de boleta de calificaciones
     */
    public function reportCardPreview(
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

        $gradingConfig = $school->gradingConfig;

        return Inertia::render('School/Reports/ReportCardPreview', [
            'school'        => $school->only('id', 'name', 'slug', 'logo_url'),
            'student'       => $student,
            'finalGrades'   => $finalGrades,
            'gradingConfig' => $gradingConfig,
            'schoolYear'    => $schoolYear,
        ]);
    }

    /**
     * Generar PDF de boleta de calificaciones
     */
    public function reportCardPdf(
        School $school,
        Student $student,
        Request $request
    ) {
        $schoolYear = SchoolYear::current()->first();
        
        $student->load(['user', 'guardians']);

        $finalGrades = GradeFinal::query()
            ->with(['groupSubject.subject', 'groupSubject.group'])
            ->where('student_id', $student->id)
            ->where('school_year_id', $schoolYear?->id)
            ->get();

        $gradingConfig = $school->gradingConfig;

        $html = view('reports.report-card', [
            'school'        => $school,
            'student'       => $student,
            'finalGrades'   => $finalGrades,
            'gradingConfig' => $gradingConfig,
            'schoolYear'    => $schoolYear,
        ])->render();

        $pdf = Pdf::loadHtml($html);
        
        $filename = sprintf(
            'boleta-%s-%s-%s.pdf',
            $student->last_name,
            $student->first_name,
            $schoolYear?->name ?? 'current'
        );

        return $pdf->download($filename);
    }

    /**
     * Mostrar vista previa de estado de cuenta
     */
    public function accountStatementPreview(
        School $school,
        Student $student,
        Request $request
    ): Response {
        $invoices = Invoice::query()
            ->with(['feeConcept', 'period', 'schoolYear'])
            ->where('student_id', $student->id)
            ->where('school_id', $school->id)
            ->orderByDesc('issue_date')
            ->get();

        $payments = Payment::query()
            ->with(['invoice'])
            ->whereHas('invoice', fn ($q) => $q->where('student_id', $student->id))
            ->orderByDesc('paid_at')
            ->get();

        $totalPending = $invoices->where('status', 'pending')->sum('total');
        $totalPaid = $payments->sum('amount');

        return Inertia::render('School/Reports/AccountStatementPreview', [
            'school'       => $school->only('id', 'name', 'slug', 'logo_url'),
            'student'      => $student,
            'invoices'     => $invoices,
            'payments'     => $payments,
            'totalPending' => $totalPending,
            'totalPaid'    => $totalPaid,
        ]);
    }

    /**
     * Generar PDF de estado de cuenta
     */
    public function accountStatementPdf(
        School $school,
        Student $student,
        Request $request
    ) {
        $invoices = Invoice::query()
            ->with(['feeConcept', 'period', 'schoolYear'])
            ->where('student_id', $student->id)
            ->where('school_id', $school->id)
            ->orderByDesc('issue_date')
            ->get();

        $payments = Payment::query()
            ->with(['invoice'])
            ->whereHas('invoice', fn ($q) => $q->where('student_id', $student->id))
            ->orderByDesc('paid_at')
            ->get();

        $html = view('reports.account-statement', [
            'school'   => $school,
            'student'  => $student,
            'invoices' => $invoices,
            'payments' => $payments,
        ])->render();

        $pdf = Pdf::loadHtml($html);
        
        $filename = sprintf(
            'estado-cuenta-%s-%s-%s.pdf',
            $student->last_name,
            $student->first_name,
            Carbon::now()->format('Y-m')
        );

        return $pdf->download($filename);
    }

    /**
     * Reporte de ingresos por período
     */
    public function incomeReport(
        School $school,
        Request $request
    ): Response {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();

        $payments = Payment::query()
            ->where('school_id', $school->id)
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->with(['invoice.student'])
            ->orderByDesc('paid_at')
            ->get();

        $totalByMethod = $payments->groupBy('payment_method')->map(function ($group) {
            return $group->sum('amount');
        });

        $totalCollected = $payments->sum('amount');

        return Inertia::render('School/Reports/IncomeReport', [
            'school'        => $school->only('id', 'name', 'slug', 'logo_url'),
            'payments'      => $payments,
            'totalByMethod' => $totalByMethod,
            'totalCollected'=> $totalCollected,
            'startDate'     => $startDate->toDateString(),
            'endDate'       => $endDate->toDateString(),
        ]);
    }

    /**
     * Generar PDF de reporte de ingresos
     */
    public function incomeReportPdf(
        School $school,
        Request $request
    ) {
        $startDate = $request->start_date ? Carbon::parse($request->start_date) : Carbon::now()->startOfMonth();
        $endDate = $request->end_date ? Carbon::parse($request->end_date) : Carbon::now()->endOfMonth();

        $payments = Payment::query()
            ->where('school_id', $school->id)
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->with(['invoice.student'])
            ->orderByDesc('paid_at')
            ->get();

        $html = view('reports.income-report', [
            'school'   => $school,
            'payments' => $payments,
            'startDate'=> $startDate,
            'endDate'  => $endDate,
        ])->render();

        $pdf = Pdf::loadHtml($html);
        
        $filename = sprintf(
            'reporte-ingresos-%s-a-%s.pdf',
            $startDate->format('Y-m-d'),
            $endDate->format('Y-m-d')
        );

        return $pdf->download($filename);
    }
}
