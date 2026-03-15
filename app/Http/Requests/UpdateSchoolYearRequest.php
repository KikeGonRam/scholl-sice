<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolYearRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schoolYear = $this->route('school_year');
        return $this->user()->hasAnyRole(['school-admin', 'coordinator'])
            && $schoolYear->isEditable();
    }

    public function rules(): array
    {
        $schoolId   = app('current.school')?->id;
        $yearId     = $this->route('school_year')?->id;

        return [
            'name' => [
                'required', 'string', 'max:20',
                'regex:/^\d{4}-\d{4}$/',
                Rule::unique('school_years', 'name')
                    ->where('school_id', $schoolId)
                    ->where('education_level', $this->education_level)
                    ->ignore($yearId),
            ],
            'start_date'      => ['required', 'date'],
            'end_date'        => ['required', 'date', 'after:start_date'],
            'period_type'     => ['required', Rule::in([
                'bimestral','trimestral','cuatrimestral','semestral',
            ])],
            'education_level' => ['required', Rule::in([
                'preescolar','primaria','secundaria',
                'preparatoria','universidad','general',
            ])],
            'notes'           => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'            => 'El nombre del ciclo es obligatorio.',
            'name.regex'               => 'El formato debe ser YYYY-YYYY. Ej: 2024-2025.',
            'name.unique'              => 'Ya existe un ciclo con ese nombre para este nivel.',
            'start_date.required'      => 'La fecha de inicio es obligatoria.',
            'end_date.required'        => 'La fecha de fin es obligatoria.',
            'end_date.after'           => 'La fecha de fin debe ser posterior al inicio.',
            'period_type.required'     => 'El tipo de período es obligatorio.',
            'education_level.required' => 'El nivel educativo es obligatorio.',
        ];
    }
}
