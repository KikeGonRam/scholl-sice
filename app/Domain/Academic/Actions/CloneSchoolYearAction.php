<?php

namespace App\Domain\Academic\Actions;

use App\Domain\Academic\Services\PeriodGeneratorService;
use App\Models\SchoolYear;

class CloneSchoolYearAction
{
    public function __construct(
        private PeriodGeneratorService $generator
    ) {}

    /** Devuelve null si el ciclo siguiente ya existe para ese nivel. */
    public function execute(SchoolYear $source): ?SchoolYear
    {
        // Calcular nuevo nombre: incrementa el año
        $newName = $this->incrementYearName($source->name);

        $exists = SchoolYear::withoutGlobalScopes()
            ->where('school_id', $source->school_id)
            ->where('education_level', $source->education_level)
            ->where('name', $newName)
            ->exists();

        if ($exists) {
            return null;
        }

        $clone = SchoolYear::create([
            'school_id' => $source->school_id,
            'name' => $newName,
            'start_date' => $source->start_date->addYear()->toDateString(),
            'end_date' => $source->end_date->addYear()->toDateString(),
            'period_type' => $source->period_type,
            'periods_count' => $source->periods_count,
            'education_level' => $source->education_level,
            'status' => 'draft',
            'is_current' => false,
            'notes' => $source->notes,
        ]);

        $this->generator->generate($clone);

        return $clone->load('periods');
    }

    private function incrementYearName(string $name): string
    {
        // Formato esperado: "2024-2025" → "2025-2026"
        if (preg_match('/^(\d{4})-(\d{4})$/', $name, $matches)) {
            return ($matches[1] + 1).'-'.($matches[2] + 1);
        }

        return $name.' (copia)';
    }
}
