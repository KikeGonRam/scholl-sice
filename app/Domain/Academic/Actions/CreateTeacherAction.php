<?php

namespace App\Domain\Academic\Actions;

use App\Http\Requests\StoreTeacherRequest;
use App\Models\School;
use App\Models\Teacher;

class CreateTeacherAction
{
    public function execute(StoreTeacherRequest $request, School $school): Teacher
    {
        $data = $request->validated();
        $data['school_id'] = $school->id;

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')
                ->store("schools/{$school->id}/teachers/photos", 'public');
        }

        return Teacher::create($data);
    }
}
