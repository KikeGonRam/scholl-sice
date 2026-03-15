<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'invoice_id'      => $this->invoice_id,
            'receipt_number'  => $this->receipt_number,
            'amount'          => $this->amount,
            'payment_method'  => $this->payment_method,
            'paid_at'         => $this->paid_at?->toDateString(),
            'reference'       => $this->reference,
            'notes'           => $this->notes,
            'receipt_url'     => $this->receiptUrl(),
            'invoice'         => $this->whenLoaded('invoice', fn () => [
                'id'      => $this->invoice?->id,
                'folio'   => $this->invoice?->folio,
                'student' => [
                    'id'        => $this->invoice?->student?->id,
                    'full_name' => $this->invoice?->student?->full_name,
                ],
                'fee_concept' => [
                    'id'   => $this->invoice?->feeConcept?->id,
                    'name' => $this->invoice?->feeConcept?->name,
                ],
            ]),
            'registered_by'   => $this->whenLoaded('registeredBy',
                fn () => $this->registeredBy->only('id', 'name')
            ),
        ];
    }

    private function receiptUrl(): ?string
    {
        $path = "schools/{$this->school_id}/receipts/{$this->receipt_number}.pdf";
        return \Illuminate\Support\Facades\Storage::disk('public')->exists($path)
            ? asset('storage/' . $path)
            : null;
    }
}
