<?php

namespace App\Domain\Finance\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class CachedIncomeReportService
{
    public function payments(int $schoolId, string $from, string $to, int $perPage = 30): LengthAwarePaginator
    {
        return Payment::query()
            ->with([
                'invoice:id,student_id,fee_concept_id,folio',
                'invoice.student:id,first_name,last_name',
                'invoice.feeConcept:id,name',
                'registeredBy:id,name',
            ])
            ->where('school_id', $schoolId)
            ->whereBetween('paid_at', [$from, $to])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function summary(int $schoolId, string $from, string $to): object
    {
        $cacheKey = $this->key('summary', $schoolId, $from, $to);

        return Cache::remember($cacheKey, now()->addMinutes(10), function () use ($schoolId, $from, $to) {
            return Payment::query()
                ->where('school_id', $schoolId)
                ->whereBetween('paid_at', [$from, $to])
                ->selectRaw('SUM(amount) AS total')
                ->selectRaw('SUM(CASE WHEN payment_method="cash" THEN amount ELSE 0 END) AS cash')
                ->selectRaw('SUM(CASE WHEN payment_method="transfer" THEN amount ELSE 0 END) AS transfer')
                ->selectRaw('SUM(CASE WHEN payment_method="card" THEN amount ELSE 0 END) AS card')
                ->first();
        });
    }

    public function overdueCount(int $schoolId): int
    {
        $cacheKey = $this->key('overdue', $schoolId, null, null);

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($schoolId) {
            return Invoice::query()
                ->where('school_id', $schoolId)
                ->overdue()
                ->count();
        });
    }

    private function key(string $prefix, int $schoolId, ?string $from, ?string $to): string
    {
        return implode(':', array_filter([
            'finance',
            $prefix,
            (string) $schoolId,
            $from,
            $to,
        ]));
    }
}
