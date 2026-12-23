<?php

namespace App\Domain\Academic\Services;

use App\Models\Period;
use App\Models\SchoolYear;
use Carbon\Carbon;

class PeriodGeneratorService
{
    /**
     * Nombres predefinidos por tipo de período.
     */
    private const NAMES = [
        'bimestral' => [
            'Primer Bimestre', 'Segundo Bimestre', 'Tercer Bimestre',
            'Cuarto Bimestre', 'Quinto Bimestre',  'Sexto Bimestre',
        ],
        'trimestral' => [
            'Primer Trimestre', 'Segundo Trimestre', 'Tercer Trimestre',
        ],
        'cuatrimestral' => [
            'Primer Cuatrimestre', 'Segundo Cuatrimestre', 'Tercer Cuatrimestre',
        ],
        'semestral' => [
            'Primer Semestre', 'Segundo Semestre',
        ],
    ];

    /**
     * Número de períodos por tipo.
     */
    private const COUNTS = [
        'bimestral' => 6,
        'trimestral' => 3,
        'cuatrimestral' => 3,
        'semestral' => 2,
    ];

    /** Número de periodos que tiene un ciclo de este tipo. */
    public static function countFor(string $periodType): int
    {
        return self::COUNTS[$periodType] ?? 3;
    }

    public function generate(SchoolYear $schoolYear): void
    {
        $count = self::countFor($schoolYear->period_type);
        $names = self::NAMES[$schoolYear->period_type] ?? [];
        $start = Carbon::parse($schoolYear->start_date);
        $end = Carbon::parse($schoolYear->end_date);
        $totalDays = $start->diffInDays($end);
        $daysEach = (int) floor($totalDays / $count);

        Period::where('school_year_id', $schoolYear->id)->delete();

        for ($i = 0; $i < $count; $i++) {
            $periodStart = $start->copy()->addDays($i * $daysEach);
            $periodEnd = ($i === $count - 1)
                ? $end->copy()
                : $start->copy()->addDays(($i + 1) * $daysEach - 1);
            $gradesDeadline = $periodEnd->copy()->addDays(5);

            Period::create([
                'school_year_id' => $schoolYear->id,
                'school_id' => $schoolYear->school_id,
                'name' => $names[$i] ?? 'Período '.($i + 1),
                'number' => $i + 1,
                'start_date' => $periodStart->toDateString(),
                'end_date' => $periodEnd->toDateString(),
                'grades_deadline' => $gradesDeadline->toDateString(),
                'status' => 'pending',
                'grades_locked' => false,
            ]);
        }

        $schoolYear->update(['periods_count' => $count]);
    }
}
