<?php

namespace App\Domain\Academic\Actions;

use App\Http\Requests\UpdateSubjectRequest;
use App\Models\Subject;

class UpdateSubjectAction
{
    public function execute(UpdateSubjectRequest $request, Subject $subject): Subject
    {
        $subject->update($request->validated());

        return $subject->fresh();
    }
}
