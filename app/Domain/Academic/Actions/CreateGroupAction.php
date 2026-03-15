<?php

namespace App\Domain\Academic\Actions;

use App\Http\Requests\StoreGroupRequest;
use App\Models\Group;
use App\Models\School;

class CreateGroupAction
{
    public function execute(StoreGroupRequest $request, School $school): Group
    {
        $data = $request->validated();
        $data['school_id'] = $school->id;

        return Group::create($data);
    }
}
