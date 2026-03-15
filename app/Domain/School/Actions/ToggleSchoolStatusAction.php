<?php

namespace App\Domain\School\Actions;

use App\Models\School;

class ToggleSchoolStatusAction
{
    public function execute(School $school): School
    {
        $school->update(['active' => ! $school->active]);

        return $school->fresh();
    }
}
