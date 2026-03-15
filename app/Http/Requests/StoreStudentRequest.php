<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStudentRequest extends FormRequest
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
            'first_name'       => ['required', 'string', 'max:80'],
            'last_name'        => ['required', 'string', 'max:80'],
            'curp'             => [
                'nullable', 'string', 'size:18',
                'regex:/^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/',
                Rule::unique('students', 'curp')->where('school_id', $schoolId),
            ],
            'birth_date'       => ['nullable', 'date', 'before:today'],
            'gender'           => ['nullable', Rule::in([
                'male','female','other','undisclosed',
            ])],
            'photo'            => ['nullable', 'image',
                                   'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'email'            => ['nullable', 'email', 'max:150'],
            'phone'            => ['nullable', 'string', 'max:20'],
            'address'          => ['nullable', 'string', 'max:255'],
            'city'             => ['nullable', 'string', 'max:100'],
            'state'            => ['nullable', 'string', 'max:100'],
            'postal_code'      => ['nullable', 'string', 'max:10'],
            'enrollment_number'=> [
                'nullable', 'string', 'max:30',
                Rule::unique('students', 'enrollment_number')
                    ->where('school_id', $schoolId),
            ],
            'education_level'  => ['nullable', Rule::in([
                'preescolar','primaria','secundaria',
                'preparatoria','universidad',
            ])],
            'grade'            => ['nullable', 'string', 'max:20'],
            'group'            => ['nullable', 'string', 'max:10'],
            'notes'            => ['nullable', 'string', 'max:1000'],
            'birth_certificate'=> ['nullable', 'file',
                                   'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'curp_document'    => ['nullable', 'file',
                                   'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required'  => 'El nombre es obligatorio.',
            'last_name.required'   => 'El apellido es obligatorio.',
            'curp.size'            => 'La CURP debe tener exactamente 18 caracteres.',
            'curp.regex'           => 'El formato de la CURP no es válido.',
            'curp.unique'          => 'Esta CURP ya está registrada en la escuela.',
            'birth_date.before'    => 'La fecha de nacimiento debe ser anterior a hoy.',
            'photo.image'          => 'La fotografía debe ser una imagen.',
            'photo.max'            => 'La fotografía no debe superar 2MB.',
            'enrollment_number.unique' => 'Esta matrícula ya está en uso.',
        ];
    }
}