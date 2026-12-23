<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_id' => $this->invoice_id,
            'receipt_number' => $this->receipt_number,
            'amount' => $this->amount,
            'payment_method' => $this->payment_method,
            'paid_at' => $this->paid_at?->toDateString(),
            'reference' => $this->reference,
            'notes' => $this->notes,
            'receipt_url' => $this->receiptUrl($request),
            'invoice' => $this->whenLoaded('invoice', fn () => [
                'id' => $this->invoice?->id,
                'folio' => $this->invoice?->folio,
                'student' => [
                    'id' => $this->invoice?->student?->id,
                    'full_name' => $this->invoice?->student?->full_name,
                ],
                'fee_concept' => [
                    'id' => $this->invoice?->feeConcept?->id,
                    'name' => $this->invoice?->feeConcept?->name,
                ],
            ]),
            'registered_by' => $this->whenLoaded('registeredBy',
                fn () => $this->registeredBy->only('id', 'name')
            ),
        ];
    }

    /** Enlace protegido: cada portal usa su propia ruta con permisos. */
    private function receiptUrl(Request $request): string
    {
        return $request->routeIs('student.*')
            ? route('student.payments.receipt', $this->id)
            : route('school.finance.payments.receipt', [app('current.school'), $this->id]);
    }
}
