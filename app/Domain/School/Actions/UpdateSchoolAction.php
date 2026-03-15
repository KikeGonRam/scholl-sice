<?php

namespace App\Domain\School\Actions;

use App\Http\Requests\UpdateSchoolRequest;
use App\Models\School;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class UpdateSchoolAction
{
    public function execute(UpdateSchoolRequest $request, School $school): School
    {
        $data = $request->validated();

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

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
