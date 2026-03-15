<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole([
            'school-admin', 'coordinator',
        ]);
    }

    public function rules(): array
    {
        $schoolId = app('current.school')?->id;
        $subjectId = $this->route('subject')?->id;

        return [
            'name'            => [
                'required', 'string', 'max:120',
                Rule::unique('subjects', 'name')
                    ->where('school_id', $schoolId)
                    ->ignore($subjectId),
            ],
            'code'            => [
                'nullable', 'string', 'max:30',
                Rule::unique('subjects', 'code')
                    ->where('school_id', $schoolId)
                    ->ignore($subjectId),
            ],
            'education_level' => ['nullable', Rule::in([
                'preescolar', 'primaria', 'secundaria', 'preparatoria', 'universidad',
            ])],
            'weekly_hours'    => ['required', 'integer', 'min:1', 'max:20'],
            'status'          => ['nullable', Rule::in(['active', 'inactive'])],
            'description'     => ['nullable', 'string', 'max:1000'],
        ];
    }
}
