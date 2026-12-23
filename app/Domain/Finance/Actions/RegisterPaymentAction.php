<?php

namespace App\Domain\Finance\Actions;

use App\Domain\Finance\Services\FolioGeneratorService;
use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterPaymentAction
{
    public function __construct(
        private FolioGeneratorService $folioService
    ) {}

    public function execute(
        Invoice $invoice,
        float $amount,
        string $method,
        string $paidAt,
        ?string $reference,
        ?string $notes,
        int $registeredBy
    ): Payment {
        return DB::transaction(function () use (
            $invoice, $amount, $method,
            $paidAt, $reference, $notes, $registeredBy
        ) {
            // Bloquea el cargo y vuelve a leer su saldo: dos cajas cobrando a la
            // vez no deben registrar más de lo que se debe.
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($amount > round($invoice->balance, 2)) {
                throw ValidationException::withMessages([
                    'amount' => 'El pago supera el saldo pendiente del cargo.',
                ]);
            }

            $school = $invoice->school;
            $payment = Payment::create([
                'school_id' => $invoice->school_id,
                'invoice_id' => $invoice->id,
                'registered_by' => $registeredBy,
                'receipt_number' => $this->folioService
                    ->nextReceiptNumber($school),
                'amount' => $amount,
                'payment_method' => $method,
                'paid_at' => $paidAt,
                'reference' => $reference,
                'notes' => $notes,
            ]);

            // Actualizar saldo de la factura
            $newPaidAmount = round((float) $invoice->paid_amount + $amount, 2);
            $newStatus = match (true) {
                $newPaidAmount >= (float) $invoice->total => 'paid',
                $newPaidAmount > 0 => 'partial',
                default => 'pending',
            };

            $invoice->update([
                'paid_amount' => $newPaidAmount,
                'status' => $newStatus,
            ]);

            return $payment;
        });
    }
}
