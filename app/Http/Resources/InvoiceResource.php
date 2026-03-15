<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'student_id'       => $this->student_id,
            'fee_concept_id'   => $this->fee_concept_id,
            'school_year_id'   => $this->school_year_id,
            'period_id'        => $this->period_id,
            'folio'            => $this->folio,
            'subtotal'         => $this->subtotal,
            'discount_amount'  => $this->discount_amount,
            'surcharge_amount' => $this->surcharge_amount,
            'total'            => $this->total,
            'paid_amount'      => $this->paid_amount,
            'balance'          => $this->balance,
            'due_date'         => $this->due_date?->toDateString(),
            'issue_date'       => $this->issue_date?->toDateString(),
            'status'           => $this->status,
            'status_label'     => $this->status_label,
            'is_overdue'       => $this->is_overdue,
            'reference_month'  => $this->reference_month,
            'notes'            => $this->notes,
            'fee_concept'      => new FeeConceptResource(
                                      $this->whenLoaded('feeConcept')
                                  ),
            'payments'         => PaymentResource::collection(
                                      $this->whenLoaded('payments')
                                  ),
        ];
    }
}
