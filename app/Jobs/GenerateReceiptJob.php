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
use Symfony\Component\HttpFoundation\StreamedResponse;

class GenerateReceiptJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        private int $paymentId,
        private int $schoolId
    ) {}

    /** Entrega el recibo y, si la cola aún no lo generó, lo crea en ese momento. */
    public static function download(Payment $payment): StreamedResponse
    {
        $disk = Storage::disk('local');

        if (! $disk->exists($payment->receiptPath())) {
            self::dispatchSync($payment->id, $payment->school_id);
        }

        return $disk->download($payment->receiptPath(), "{$payment->receipt_number}.pdf");
    }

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
            'school' => $school,
        ])->setPaper('a5', 'portrait');

        // Disco privado: el recibo lleva nombre y matrícula, y su folio es
        // consecutivo, así que en el disco público cualquiera podría adivinarlo.
        Storage::disk('local')->put($payment->receiptPath(), $pdf->output());
    }
}
