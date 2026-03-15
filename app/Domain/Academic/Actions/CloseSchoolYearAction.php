<?php

namespace App\Domain\Academic\Actions;

use App\Models\Period;
use App\Models\SchoolYear;
use Illuminate\Support\Facades\DB;

class CloseSchoolYearAction
{
    public function execute(SchoolYear $schoolYear): SchoolYear
    {
        DB::transaction(function () use ($schoolYear) {
            // Cerrar y bloquear todos los períodos
            Period::where('school_year_id', $schoolYear->id)
                ->update([
                    'status'        => 'closed',
                    'grades_locked' => true,
                ]);

            $schoolYear->update([
                'status'     => 'closed',
                'is_current' => false,
            ]);
        });

        return $schoolYear->fresh();
    }
}
