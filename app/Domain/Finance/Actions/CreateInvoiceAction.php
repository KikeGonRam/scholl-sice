<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Services\FolioGeneratorService;
use App\Models\Invoice;
use App\Models\Scholarship;
use App\Models\School;

class CreateInvoiceAction
{
    public function __construct(
        private FolioGeneratorService $folioService
    ) {}

    public function execute(array $data, School $school): Invoice
    {
        $subtotal = (float) $data['subtotal'];

        $discountAmount = Scholarship::discountFor(
            (int) $data['student_id'],
            (int) $data['fee_concept_id'],
            $subtotal
        );

        $total = round($subtotal - $discountAmount + (float) ($data['surcharge_amount'] ?? 0), 2);

        return Invoice::create([
            'school_id' => $school->id,
            'student_id' => $data['student_id'],
            'fee_concept_id' => $data['fee_concept_id'],
            'school_year_id' => $data['school_year_id'] ?? null,
            'period_id' => $data['period_id'] ?? null,
            'folio' => $this->folioService->nextInvoiceFolio($school),
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'surcharge_amount' => $data['surcharge_amount'] ?? 0,
            'total' => $total,
            'paid_amount' => 0,
            'due_date' => $data['due_date'],
            'issue_date' => today()->toDateString(),
            // Una beca completa deja el cargo saldado.
            'status' => $total > 0 ? 'pending' : 'paid',
            'reference_month' => $data['reference_month'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);
    }
}
