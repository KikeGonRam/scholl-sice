<?php

namespace App\Domain\Finance\Services;

use App\Models\FeeConcept;
use App\Models\Invoice;
use App\Models\Period;
use App\Models\Scholarship;
use App\Models\School;
use App\Models\SchoolYear;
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
            ->when($concept->education_levels, fn ($q) => $q->whereIn('education_level', $concept->education_levels)
            )
            ->get();

        $count = 0;
        $dueDate = $this->dueDate($concept, $referenceMonth);

        DB::transaction(function () use (
            $students, $school, $concept,
            $schoolYear, $period, $referenceMonth, $dueDate, &$count
        ) {
            foreach ($students as $student) {
                // Evitar duplicados
                $exists = Invoice::withoutGlobalScopes()
                    ->where('school_id', $school->id)
                    ->where('student_id', $student->id)
                    ->where('fee_concept_id', $concept->id)
                    ->where('status', '!=', 'cancelled')
                    ->when($period, fn ($q) => $q->where('period_id', $period->id)
                    )
                    ->when($referenceMonth, fn ($q) => $q->where('reference_month', $referenceMonth)
                    )
                    ->exists();

                if ($exists) {
                    continue;
                }

                $subtotal = (float) $concept->amount;
                $discountAmount = Scholarship::discountFor($student->id, $concept->id, $subtotal);
                $total = round($subtotal - $discountAmount, 2);

                Invoice::create([
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'fee_concept_id' => $concept->id,
                    'school_year_id' => $schoolYear->id,
                    'period_id' => $period?->id,
                    'folio' => $this->folioService
                        ->nextInvoiceFolio($school),
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'surcharge_amount' => 0,
                    'total' => $total,
                    'paid_amount' => 0,
                    'due_date' => $dueDate->toDateString(),
                    'issue_date' => today()->toDateString(),
                    'status' => $total > 0 ? 'pending' : 'paid',
                    'reference_month' => $referenceMonth,
                ]);

                $count++;
            }
        });

        return $count;
    }

    /**
     * Día de pago del mes que se cobra. Si ya pasó, el siguiente mes con esa
     * fecha por delante, para que un cargo nunca nazca vencido.
     */
    private function dueDate(FeeConcept $concept, ?string $referenceMonth): Carbon
    {
        $dueDate = ($referenceMonth ? Carbon::parse("{$referenceMonth}-01") : today())
            ->startOfDay()
            ->day($concept->due_day);

        if ($dueDate->lt(today())) {
            $dueDate = today()->day($concept->due_day);
        }

        return $dueDate->lt(today()) ? $dueDate->addMonthNoOverflow() : $dueDate;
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
            ->whereDate('due_date', '<', today())
            ->update(['status' => 'overdue']);
    }
}
