<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Services\FolioGeneratorService;
use App\Models\Invoice;
use App\Models\School;
use App\Models\Scholarship;

class CreateInvoiceAction
{
    public function __construct(
        private FolioGeneratorService $folioService
    ) {}

    public function execute(array $data, School $school): Invoice
    {
        $subtotal = (float) $data['subtotal'];

        // Aplicar beca si existe
        $discountAmount = 0.0;
        if (! empty($data['student_id'])) {
            $scholarship = Scholarship::withoutGlobalScopes()
                ->where('student_id', $data['student_id'])
                ->where('active', true)
                ->where(fn ($q) =>
                    $q->where('fee_concept_id', $data['fee_concept_id'])
                      ->orWhereNull('fee_concept_id')
                )
                ->where('start_date', '<=', today())
                ->where(fn ($q) =>
                    $q->whereNull('end_date')
                      ->orWhere('end_date', '>=', today())
                )
                ->first();

            if ($scholarship) {
                $discountAmount = $subtotal
                    * ($scholarship->discount_percent / 100)
                    + (float) $scholarship->fixed_discount;
            }
        }

        $total = max(0, $subtotal - $discountAmount + (float) ($data['surcharge_amount'] ?? 0));

        return Invoice::create([
            'school_id'        => $school->id,
            'student_id'       => $data['student_id'],
            'fee_concept_id'   => $data['fee_concept_id'],
            'school_year_id'   => $data['school_year_id'] ?? null,
            'period_id'        => $data['period_id'] ?? null,
            'folio'            => $this->folioService->nextInvoiceFolio($school),
            'subtotal'         => $subtotal,
            'discount_amount'  => $discountAmount,
            'surcharge_amount' => $data['surcharge_amount'] ?? 0,
            'total'            => $total,
            'paid_amount'      => 0,
            'due_date'         => $data['due_date'],
            'issue_date'       => today()->toDateString(),
            'status'           => 'pending',
            'reference_month'  => $data['reference_month'] ?? null,
            'notes'            => $data['notes'] ?? null,
        ]);
    }
}
