<?php

namespace App\Domain\Enrollment\Actions;

use App\Domain\Enrollment\Services\EnrollmentNumberService;
use App\Http\Requests\StoreStudentRequest;
use App\Models\School;
use App\Models\Student;
use Illuminate\Support\Facades\Storage;

class CreateStudentAction
{
    public function __construct(
        private EnrollmentNumberService $enrollmentService
    ) {}

    public function execute(StoreStudentRequest $request, School $school): Student
    {
        $data = $request->validated();
        $data['school_id'] = $school->id;

        // Matrícula: usar la enviada o generar automáticamente
        if (empty($data['enrollment_number'])) {
            $data['enrollment_number'] = $this->enrollmentService->generate($school);
        }

        // Foto
        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')
                ->store("schools/{$school->id}/students/photos", 'public');
        }

        // Documentos
        $documents = [];
        foreach (['birth_certificate', 'curp_document'] as $docKey) {
            if ($request->hasFile($docKey)) {
                $documents[$docKey] = $request->file($docKey)
                    ->store("schools/{$school->id}/students/documents", 'public');
            }
        }
        if (! empty($documents)) {
            $data['documents'] = $documents;
        }

        return Student::create($data);
    }
}