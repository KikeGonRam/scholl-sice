<?php

namespace App\Domain\School\Actions;

use App\Http\Requests\UpdateSchoolGeneralRequest;
use App\Models\School;
use Illuminate\Support\Facades\Storage;

class UpdateSchoolGeneralAction
{
    public function execute(
        UpdateSchoolGeneralRequest $request,
        School $school
    ): School {
        $data = $request->validated();

        if ($request->hasFile('logo')) {
            if ($school->logo) {
                Storage::disk('public')->delete($school->logo);
            }
            $data['logo'] = $request->file('logo')
                ->store('schools/logos', 'public');
        }

        $school->update($data);

        return $school->fresh();
    }
}
