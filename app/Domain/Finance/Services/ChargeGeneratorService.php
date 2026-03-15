<?php

namespace App\Domain\Finance\Services;

use App\Models\FeeConcept;
use App\Models\Invoice;
use App\Models\Period;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Scholarship;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ChargeGeneratorService
{
    public function __construct(
        private FolioGeneratorService $folioService
    ) {}

    /**
     * Genera cargos automaticos para todos los alumnos
     * activos de la escuela segun el concepto y periodo/mes.
     */
    public function generateForPeriod(
        School $school,
        FeeConcept $concept,
        SchoolYear $schoolYear,
        ?Period $period = null,
        ?string $referenceMonth = null
    ): int {
        $students = Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('status', 'active')
            ->when($concept->education_levels, fn ($q) =>
                $q->whereIn('education_level', $concept->education_levels)
            )
            ->get();

        $count = 0;

        DB::transaction(function () use (
            $students, $school, $concept,
            $schoolYear, $period, $referenceMonth, &$count
        ) {
            foreach ($students as $student) {
                // Evitar duplicados
                $exists = Invoice::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('student_id', $student->id)
                    ->where('fee_concept_id', $concept->id)
                    ->when($period, fn ($q) =>
                        $q->where('period_id', $period->id)
                    )
                    ->when($referenceMonth, fn ($q) =>
                        $q->where('reference_month', $referenceMonth)
                    )
                    ->exists();

                if ($exists) continue;

                // Calcular descuento por beca
                $scholarship = Scholarship::withoutGlobalScopes()
                    ->where('student_id', $student->id)
                    ->where('active', true)
                    ->where(fn ($q) =>
                        $q->where('fee_concept_id', $concept->id)
                          ->orWhereNull('fee_concept_id')
                    )
                    ->where('start_date', '<=', today())
                    ->where(fn ($q) =>
                        $q->whereNull('end_date')
                          ->orWhere('end_date', '>=', today())
                    )
                    ->first();

                $subtotal       = (float) $concept->amount;
                $discountAmount = 0.0;

                if ($scholarship) {
                    $discountAmount = $subtotal
                        * ($scholarship->discount_percent / 100)
                        + (float) $scholarship->fixed_discount;
                }

                $total    = max(0, $subtotal - $discountAmount);
                $dueDate  = Carbon::now()->day($concept->due_day);
                if ($dueDate->isPast()) {
                    $dueDate->addMonth();
                }

                Invoice::create([
                    'school_id'       => $school->id,
                    'student_id'      => $student->id,
                    'fee_concept_id'  => $concept->id,
                    'school_year_id'  => $schoolYear->id,
                    'period_id'       => $period?->id,
                    'folio'           => $this->folioService
                                            ->nextInvoiceFolio($school),
                    'subtotal'        => $subtotal,
                    'discount_amount' => $discountAmount,
                    'surcharge_amount'=> 0,
                    'total'           => $total,
                    'paid_amount'     => 0,
                    'due_date'        => $dueDate->toDateString(),
                    'issue_date'      => today()->toDateString(),
                    'status'          => 'pending',
                    'reference_month' => $referenceMonth,
                ]);

                $count++;
            }
        });

        return $count;
    }

    /**
     * Marca como vencidas las facturas no pagadas
     * cuya fecha de vencimiento ya paso.
     */
    public function markOverdue(School $school): int
    {
        return Invoice::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->where('due_date', '<', today())
            ->update(['status' => 'overdue']);
    }
}
