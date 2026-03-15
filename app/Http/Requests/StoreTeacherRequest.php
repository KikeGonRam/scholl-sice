<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTeacherRequest extends FormRequest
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
            'rfc'              => [
                'nullable', 'string', 'max:13',
                Rule::unique('teachers', 'rfc')->where('school_id', $schoolId),
            ],
            'curp'             => [
                'nullable', 'string', 'size:18',
                'regex:/^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/',
                Rule::unique('teachers', 'curp')->where('school_id', $schoolId),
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
            'notes'            => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required'    => 'El nombre es obligatorio.',
            'last_name.required'     => 'El apellido es obligatorio.',
            'rfc.unique'             => 'El RFC ya existe en esta escuela.',
            'curp.size'              => 'La CURP debe tener 18 caracteres.',
            'curp.regex'             => 'El formato de la CURP no es valido.',
            'curp.unique'            => 'La CURP ya existe en esta escuela.',
            'contract_type.required' => 'El tipo de contrato es obligatorio.',
        ];
    }
}
