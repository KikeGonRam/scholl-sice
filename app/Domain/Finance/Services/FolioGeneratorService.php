<?php

namespace App\Domain\Finance\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\School;

class FolioGeneratorService
{
    public function nextInvoiceFolio(School $school): string
    {
        $prefix = 'F' . date('Y');
        $last   = Invoice::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('folio', 'like', "{$prefix}-%")
            ->orderByDesc('folio')
            ->value('folio');

        $next = $last
            ? ((int) explode('-', $last)[1]) + 1
            : 1;

        return sprintf('%s-%05d', $prefix, $next);
    }

    public function nextReceiptNumber(School $school): string
    {
        $prefix = 'R' . date('Y');
        $last   = Payment::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('receipt_number', 'like', "{$prefix}-%")
            ->orderByDesc('receipt_number')
            ->value('receipt_number');

        $next = $last
            ? ((int) explode('-', $last)[1]) + 1
            : 1;

        return sprintf('%s-%05d', $prefix, $next);
    }
}
