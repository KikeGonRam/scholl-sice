<?php

namespace App\Domain\Academic\Actions;

use App\Http\Requests\UpdateGroupRequest;
use App\Models\Group;

class UpdateGroupAction
{
    public function execute(UpdateGroupRequest $request, Group $group): Group
    {
        $group->update($request->validated());

        return $group->fresh();
    }
}
