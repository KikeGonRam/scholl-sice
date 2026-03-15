<?php

namespace App\Domain\Academic\Actions;

use App\Models\SchoolYear;
use Illuminate\Support\Facades\DB;

class ActivateSchoolYearAction
{
    public function execute(SchoolYear $schoolYear): SchoolYear
    {
        DB::transaction(function () use ($schoolYear) {
            // Desactivar todos los ciclos de la misma escuela
            SchoolYear::withoutGlobalScopes()
                ->where('school_id', $schoolYear->school_id)
                ->where('id', '!=', $schoolYear->id)
                ->update(['is_current' => false]);

            // Solo los que estaban activos pasan a cerrado
            SchoolYear::withoutGlobalScopes()
                ->where('school_id', $schoolYear->school_id)
                ->where('status', 'active')
                ->where('id', '!=', $schoolYear->id)
                ->update(['status' => 'closed']);

            $schoolYear->update([
                'status'     => 'active',
                'is_current' => true,
            ]);
        });

        return $schoolYear->fresh();
    }
}
