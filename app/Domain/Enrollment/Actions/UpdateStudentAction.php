<?php

namespace App\Domain\Enrollment\Actions;

use App\Http\Requests\UpdateStudentRequest;
use App\Models\Student;
use Illuminate\Support\Facades\Storage;

class UpdateStudentAction
{
    public function execute(UpdateStudentRequest $request, Student $student): Student
    {
        $data = $request->validated();

        if ($request->hasFile('photo')) {
            if ($student->photo) {
                Storage::disk('public')->delete($student->photo);
            }
            $data['photo'] = $request->file('photo')
                ->store("schools/{$student->school_id}/students/photos", 'public');
        }

        // Documentos adicionales sin borrar los existentes
        $documents = $student->documents ?? [];
        foreach (['birth_certificate', 'curp_document'] as $docKey) {
            if ($request->hasFile($docKey)) {
                if (! empty($documents[$docKey])) {
                    Storage::disk('public')->delete($documents[$docKey]);
                }
                $documents[$docKey] = $request->file($docKey)
                    ->store("schools/{$student->school_id}/students/documents", 'public');
            }
        }
        $data['documents'] = $documents;

        $student->update($data);

        return $student->fresh();
    }
}