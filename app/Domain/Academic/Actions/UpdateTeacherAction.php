<?php

namespace App\Domain\Academic\Actions;

use App\Http\Requests\UpdateTeacherRequest;
use App\Models\Teacher;
use Illuminate\Support\Facades\Storage;

class UpdateTeacherAction
{
    public function execute(UpdateTeacherRequest $request, Teacher $teacher): Teacher
    {
        $data = $request->validated();

        if ($request->hasFile('photo')) {
            if ($teacher->photo) {
                Storage::disk('public')->delete($teacher->photo);
            }

            $data['photo'] = $request->file('photo')
                ->store("schools/{$teacher->school_id}/teachers/photos", 'public');
        }

        if (($data['status'] ?? null) !== 'withdrawn') {
            $data['withdrawal_date'] = null;
        }

        if (($data['status'] ?? null) === 'withdrawn' && empty($teacher->withdrawal_date)) {
            $data['withdrawal_date'] = now()->toDateString();
        }

        $teacher->update($data);

        return $teacher->fresh();
    }
}
