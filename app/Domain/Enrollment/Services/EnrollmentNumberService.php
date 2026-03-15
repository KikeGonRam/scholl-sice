<?php

namespace App\Domain\Enrollment\Services;

use App\Models\School;
use App\Models\Student;

class EnrollmentNumberService
{
    /**
     * Genera matrícula con formato: AÑO-CONSECUTIVO
     * Ejemplo: 2025-0001, 2025-0042
     */
    public function generate(School $school): string
    {
        $year = now()->year;

        $last = Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('enrollment_number', 'like', "{$year}-%")
            ->orderByDesc('enrollment_number')
            ->value('enrollment_number');

        if ($last) {
            $parts      = explode('-', $last);
            $consecutive = (int) end($parts) + 1;
        } else {
            $consecutive = 1;
        }

        return sprintf('%d-%04d', $year, $consecutive);
    }

    /**
     * Verifica que la matrícula no esté duplicada en la escuela.
     */
    public function isUnique(School $school, string $number, ?int $excludeId = null): bool
    {
        return ! Student::withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->where('enrollment_number', $number)
            ->when($excludeId, fn ($q) => $q->where('id', '!=', $excludeId))
            ->exists();
    }
}