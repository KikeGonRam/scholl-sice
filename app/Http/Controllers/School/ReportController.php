<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Support\SchoolReports;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Descargas en PDF. La vista en pantalla de cada reporte ya existe en
 * Calificaciones y Cobranza, así que las rutas de vista previa llevan ahí.
 */
class ReportController extends Controller
{
    public function reportCardPreview(School $school, Student $student): RedirectResponse
    {
        return redirect()->route('school.grades.report-card', [$school, $student]);
    }

    public function reportCardPdf(School $school, Student $student): Response
    {
        return SchoolReports::reportCard($school, $student, SchoolYear::current()->first());
    }

    public function accountStatementPreview(School $school, Student $student): RedirectResponse
    {
        return redirect()->route('school.finance.student', [$school, $student]);
    }

    public function accountStatementPdf(School $school, Student $student): Response
    {
        return SchoolReports::accountStatement($school, $student);
    }

    public function incomeReport(School $school, Request $request): RedirectResponse
    {
        return redirect()->route('school.finance.reports.income', [$school, ...$request->only(['from', 'to'])]);
    }

    public function incomeReportPdf(School $school, Request $request): Response
    {
        $range = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        return SchoolReports::income(
            $school,
            Carbon::parse($range['from'] ?? now()->startOfMonth()),
            Carbon::parse($range['to'] ?? now()->endOfMonth()),
        );
    }
}
