<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeacherRequest extends FormRequest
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
        $teacherId = $this->route('teacher')?->id;

        return [
            'first_name'       => ['required', 'string', 'max:80'],
            'last_name'        => ['required', 'string', 'max:80'],
            'rfc'              => [
                'nullable', 'string', 'max:13',
                Rule::unique('teachers', 'rfc')
                    ->where('school_id', $schoolId)
                    ->ignore($teacherId),
            ],
            'curp'             => [
                'nullable', 'string', 'size:18',
                'regex:/^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/',
                Rule::unique('teachers', 'curp')
                    ->where('school_id', $schoolId)
                    ->ignore($teacherId),
            ],
            'photo'            => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'specialty'        => ['nullable', 'string', 'max:150'],
            'contract_type'    => ['required', Rule::in(['base', 'interino', 'hora-clase'])],
            'education_levels' => ['nullable', 'array'],
            'education_levels.*' => [Rule::in([
                'preescolar', 'primaria', 'secundaria', 'preparatoria', 'universidad',
            ])],
            'email'            => ['nullable', 'email', 'max:150'],
            'phone'            => ['nullable', 'string', 'max:20'],
            'address'          => ['nullable', 'string', 'max:255'],
            'city'             => ['nullable', 'string', 'max:100'],
            'state'            => ['nullable', 'string', 'max:100'],
            'postal_code'      => ['nullable', 'string', 'max:10'],
            'status'           => ['nullable', Rule::in(['active', 'inactive', 'withdrawn'])],
            'notes'            => ['nullable', 'string', 'max:1000'],
        ];
    }
}
