<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Models\School;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class GenerateReceiptJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private int $paymentId,
        private int $schoolId
    ) {}

    public function handle(): void
    {
        $payment = Payment::with([
            'invoice.student',
            'invoice.feeConcept',
            'registeredBy',
        ])->findOrFail($this->paymentId);

        $school = School::findOrFail($this->schoolId);

        $pdf = Pdf::loadView('pdf.receipt', [
            'payment' => $payment,
            'school'  => $school,
        ])->setPaper('half-letter', 'portrait');

        $path = "schools/{$this->schoolId}/receipts/"
              . "{$payment->receipt_number}.pdf";

        Storage::disk('public')->put($path, $pdf->output());
    }
}
