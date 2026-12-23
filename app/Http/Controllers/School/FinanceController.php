<?php

namespace App\Http\Controllers\School;

use App\Domain\Finance\Actions\CreateInvoiceAction;
use App\Domain\Finance\Actions\RegisterPaymentAction;
use App\Domain\Finance\Services\CachedIncomeReportService;
use App\Domain\Finance\Services\ChargeGeneratorService;
use App\Http\Controllers\Controller;
use App\Http\Resources\FeeConceptResource;
use App\Http\Resources\InvoiceResource;
use App\Http\Resources\PaymentResource;
use App\Jobs\GenerateReceiptJob;
use App\Models\FeeConcept;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Period;
use App\Models\Scholarship;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Support\InSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceController extends Controller
{
    // ── Conceptos de pago ────────────────────────────

    public function concepts(School $school): Response
    {
        $concepts = FeeConcept::withCount('invoices')
            ->where('school_id', $school->id)
            ->orderBy('name')
            ->paginate(20);

        return Inertia::render('School/Finance/Concepts', [
            'school' => $school->only('id', 'name', 'slug'),
            'concepts' => $concepts->through(fn ($item) => FeeConceptResource::make($item)->resolve()),
            'schoolYears' => SchoolYear::where('school_id', $school->id)
                ->orderByDesc('start_date')
                ->get(['id', 'name']),
            'periods' => Period::where('school_id', $school->id)
                ->orderByDesc('start_date')
                ->get(['id', 'name']),
        ]);
    }

    public function storeConcept(Request $request, School $school): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'code' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'min:0'],
            'frequency' => ['required', 'in:monthly,per_period,one_time,annual'],
            'education_levels' => ['nullable', 'array'],
            'is_mandatory' => ['boolean'],
            'auto_generate' => ['boolean'],
            'due_day' => ['required', 'integer', 'min:1', 'max:28'],
            'surcharge_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $data['school_id'] = $school->id;
        FeeConcept::create($data);

        return back()->with('success', "Concepto \"{$data['name']}\" creado.");
    }

    public function updateConcept(
        Request $request,
        School $school,
        FeeConcept $concept
    ): RedirectResponse {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:0'],
            'frequency' => ['required', 'in:monthly,per_period,one_time,annual'],
            'due_day' => ['required', 'integer', 'min:1', 'max:28'],
            'surcharge_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'active' => ['boolean'],
        ]);

        $concept->update($data);

        return back()->with('success', 'Concepto actualizado.');
    }

    // ── Generar cargos automáticos ───────────────────

    public function generateCharges(
        Request $request,
        School $school,
        ChargeGeneratorService $service
    ): RedirectResponse {
        $request->validate([
            'fee_concept_id' => ['required', 'integer', InSchool::exists('fee_concepts')],
            'school_year_id' => ['required', 'integer', InSchool::exists('school_years')],
            'period_id' => ['nullable', 'integer', InSchool::exists('periods')],
            'reference_month' => ['nullable', 'string', 'regex:/^\d{4}-\d{2}$/'],
        ]);

        $concept = FeeConcept::findOrFail($request->fee_concept_id);
        $schoolYear = SchoolYear::findOrFail($request->school_year_id);
        $period = $request->period_id
            ? Period::findOrFail($request->period_id)
            : null;

        $count = $service->generateForPeriod(
            $school,
            $concept,
            $schoolYear,
            $period,
            $request->reference_month
        );

        return back()->with('success',
            "{$count} cargos generados para \"{$concept->name}\"."
        );
    }

    // ── Estado de cuenta por alumno ──────────────────

    public function studentAccount(
        School $school,
        Student $student,
        Request $request
    ): Response {
        $invoices = Invoice::with(['feeConcept', 'payments'])
            ->where('student_id', $student->id)
            ->when($request->status, fn ($q, $v) => $q->where('status', $v)
            )
            ->when($request->year_id, fn ($q, $v) => $q->where('school_year_id', $v)
            )
            ->orderByDesc('due_date')
            ->paginate(15)
            ->withQueryString();

        $totals = Invoice::totalsFor($student->id);

        $scholarships = Scholarship::with('feeConcept')
            ->where('student_id', $student->id)
            ->where('active', true)
            ->get();

        $schoolYears = SchoolYear::orderByDesc('start_date')
            ->get(['id', 'name', 'is_current']);

        return Inertia::render('School/Finance/StudentAccount', [
            'concepts' => FeeConcept::where('active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'amount']),
            'school' => $school->only('id', 'name', 'slug'),
            'student' => $student->only(
                'id', 'full_name', 'enrollment_number',
                'photo_url', 'education_level', 'grade', 'group'
            ),
            'invoices' => $invoices->through(fn ($item) => InvoiceResource::make($item)->resolve()),
            'totals' => $totals,
            'scholarships' => $scholarships,
            'schoolYears' => $schoolYears,
            'filters' => $request->only(['status', 'year_id']),
        ]);
    }

    // ── Crear cargo manual ───────────────────────────

    public function storeInvoice(
        Request $request,
        School $school,
        CreateInvoiceAction $action
    ): RedirectResponse {
        $data = $request->validate([
            'student_id' => ['required', 'integer', InSchool::exists('students')],
            'fee_concept_id' => ['required', 'integer', InSchool::exists('fee_concepts')],
            'school_year_id' => ['nullable', 'integer', InSchool::exists('school_years')],
            'period_id' => ['nullable', 'integer', InSchool::exists('periods')],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'surcharge_amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
            'reference_month' => ['nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $invoice = $action->execute($data, $school);

        return back()->with('success',
            "Cargo registrado. Folio: {$invoice->folio}"
        );
    }

    // ── Registrar pago ───────────────────────────────

    public function registerPayment(
        Request $request,
        School $school,
        Invoice $invoice,
        RegisterPaymentAction $action
    ): RedirectResponse {
        abort_if(
            $invoice->status === 'cancelled',
            403,
            'No se puede cobrar un cargo cancelado.'
        );

        $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01',
                'max:'.$invoice->balance],
            'payment_method' => ['required',
                'in:cash,transfer,card,check,other'],
            'paid_at' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = $action->execute(
            $invoice,
            (float) $request->amount,
            $request->payment_method,
            $request->paid_at,
            $request->reference,
            $request->notes,
            $request->user()->id
        );

        GenerateReceiptJob::dispatch($payment->id, $school->id);

        return back()->with('success',
            "Pago registrado. Recibo: {$payment->receipt_number}"
        );
    }

    // ── Descargar recibo ─────────────────────────────

    public function receipt(School $school, Payment $payment): StreamedResponse
    {
        return GenerateReceiptJob::download($payment);
    }

    // ── Cancelar cargo ───────────────────────────────

    public function cancelInvoice(
        School $school,
        Invoice $invoice
    ): RedirectResponse {
        abort_if(
            $invoice->status === 'paid',
            403,
            'No se puede cancelar un cargo ya pagado.'
        );

        $invoice->update(['status' => 'cancelled']);

        return back()->with('success', "Cargo {$invoice->folio} cancelado.");
    }

    // ── Reporte de ingresos ──────────────────────────

    public function incomeReport(
        School $school,
        Request $request,
        CachedIncomeReportService $reportService
    ): Response {
        $from = $request->from ?? now()->startOfMonth()->toDateString();
        $to = $request->to ?? now()->endOfMonth()->toDateString();

        $payments = $reportService->payments($school->id, $from, $to);
        $summary = $reportService->summary($school->id, $from, $to);
        $overdue = $reportService->overdueCount($school->id);

        return Inertia::render('School/Finance/IncomeReport', [
            'school' => $school->only('id', 'name', 'slug'),
            'payments' => $payments->through(fn ($item) => PaymentResource::make($item)->resolve()),
            'summary' => $summary,
            'overdue' => $overdue,
            'filters' => compact('from', 'to'),
        ]);
    }
}
