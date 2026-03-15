<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole([
            'school-admin', 'coordinator', 'secretary',
        ]);
    }

    public function rules(): array
    {
        $schoolId = app('current.school')?->id;

        return [
            'school_year_id'  => [
                'required',
                Rule::exists('school_years', 'id')->where('school_id', $schoolId),
            ],
            'tutor_teacher_id' => [
                'nullable',
                Rule::exists('teachers', 'id')->where('school_id', $schoolId),
            ],
            'name'            => ['required', 'string', 'max:20'],
            'grade'           => ['nullable', 'string', 'max:20'],
            'education_level' => ['nullable', Rule::in([
                'preescolar', 'primaria', 'secundaria', 'preparatoria', 'universidad',
            ])],
            'shift'           => ['required', Rule::in(['morning', 'afternoon', 'evening'])],
            'capacity'        => ['nullable', 'integer', 'min:1', 'max:100'],
            'notes'           => ['nullable', 'string', 'max:1000'],
        ];
    }
}
