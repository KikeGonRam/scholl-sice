<?php

namespace App\Domain\Academic\Actions;

use App\Http\Requests\StoreSubjectRequest;
use App\Models\School;
use App\Models\Subject;

class CreateSubjectAction
{
    public function execute(StoreSubjectRequest $request, School $school): Subject
    {
        $data = $request->validated();
        $data['school_id'] = $school->id;

        return Subject::create($data);
    }
}
