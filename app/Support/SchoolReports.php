<?php

namespace App\Support;

use App\Models\GradeFinal;
use App\Models\GradingConfig;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Reportes en PDF. Reciben la escuela de forma explícita para dar el mismo
 * resultado desde el panel escolar y desde el portal del alumno.
 */
final class SchoolReports
{
    public static function reportCard(School $school, Student $student, ?SchoolYear $year): Response
    {
        $finals = GradeFinal::withoutGlobalScopes()
            ->with(['groupSubject.subject'])
            ->where('student_id', $student->id)
            ->where('school_year_id', $year?->id)
            ->get();

        return self::download('pdf.report-card', "boleta {$student->full_name} {$year?->name}", [
            'school' => $school,
            'student' => $student,
            'schoolYear' => $year,
            'finals' => $finals,
            'average' => $finals->whereNotNull('average_score')->avg('average_score'),
            'config' => GradingConfig::forSchool($school),
        ]);
    }

    public static function accountStatement(School $school, Student $student): Response
    {
        $invoices = Invoice::withoutGlobalScopes()
            ->with(['feeConcept', 'payments'])
            ->where('school_id', $school->id)
            ->where('student_id', $student->id)
            ->where('status', '!=', 'cancelled')
            ->whereNull('deleted_at')
            ->orderBy('due_date')
            ->get();

        return self::download('pdf.account-statement', "estado de cuenta {$student->full_name} ".now()->format('Y-m-d'), [
            'school' => $school,
            'student' => $student,
            'invoices' => $invoices,
            'charged' => $invoices->sum('total'),
            'paid' => $invoices->sum('paid_amount'),
        ]);
    }

    public static function income(School $school, Carbon $from, Carbon $to): Response
    {
        $payments = Payment::withoutGlobalScopes()
            ->with(['invoice.student', 'invoice.feeConcept'])
            ->where('school_id', $school->id)
            ->whereDate('paid_at', '>=', $from)
            ->whereDate('paid_at', '<=', $to)
            ->orderBy('paid_at')
            ->get();

        return self::download('pdf.income', "ingresos {$from->toDateString()} a {$to->toDateString()}", [
            'school' => $school,
            'from' => $from,
            'to' => $to,
            'payments' => $payments,
            'byMethod' => $payments->groupBy('payment_method')->map->sum('amount'),
        ]);
    }

    private static function download(string $view, string $name, array $data): Response
    {
        return Pdf::loadView($view, $data)->download(Str::slug($name).'.pdf');
    }
}
