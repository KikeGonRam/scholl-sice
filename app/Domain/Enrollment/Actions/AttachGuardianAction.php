<?php

namespace App\Domain\Enrollment\Actions;

use App\Http\Requests\StoreGuardianRequest;
use App\Models\Guardian;
use App\Models\Student;
use Illuminate\Support\Facades\DB;

class AttachGuardianAction
{
    public function execute(StoreGuardianRequest $request, Student $student): Guardian
    {
        return DB::transaction(function () use ($request, $student) {
            $data = $request->validated();
            $data['school_id'] = $student->school_id;
            $data['student_id'] = $student->id;

            // Si este tutor es primario, desmarcar el anterior
            if (! empty($data['is_primary'])) {
                Guardian::where('student_id', $student->id)
                    ->update(['is_primary' => false]);
            }

            return Guardian::create($data);
        });
    }
}
