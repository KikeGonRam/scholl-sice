<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('super-admin');
    }

    public function rules(): array
    {
        $schoolId = $this->route('school')?->id;

        return [
            'name'             => ['required', 'string', 'max:150'],
            'slug'             => ['nullable', 'string', 'max:100',
                                   'regex:/^[a-z0-9\-]+$/',
                                   Rule::unique('schools', 'slug')
                                       ->ignore($schoolId)],
            'cct'              => ['nullable', 'string', 'max:20'],
            'phone'            => ['nullable', 'string', 'max:20'],
            'email'            => ['nullable', 'email', 'max:150'],
            'address'          => ['nullable', 'string', 'max:255'],
            'city'             => ['nullable', 'string', 'max:100'],
            'state'            => ['nullable', 'string', 'max:100'],
            'postal_code'      => ['nullable', 'string', 'max:10'],
            'website'          => ['nullable', 'url', 'max:255'],
            'director_name'    => ['nullable', 'string', 'max:150'],
            'education_levels' => ['nullable', 'array'],
            'education_levels.*' => ['string',
                                     Rule::in(['preescolar','primaria',
                                               'secundaria','preparatoria',
                                               'universidad'])],
            'plan'             => ['required',
                                   Rule::in(['basic','professional','enterprise'])],
            'max_students'     => ['required', 'integer', 'min:1', 'max:99999'],
            'logo'             => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp',
                                   'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'        => 'El nombre de la escuela es obligatorio.',
            'slug.unique'          => 'Este slug ya está en uso, elige otro.',
            'slug.regex'           => 'El slug solo puede contener letras minúsculas, números y guiones.',
            'email.email'          => 'Ingresa un correo electrónico válido.',
            'website.url'          => 'Ingresa una URL válida (incluye https://).',
            'plan.in'              => 'El plan seleccionado no es válido.',
            'max_students.required'=> 'El límite de alumnos es obligatorio.',
            'logo.image'           => 'El logo debe ser una imagen.',
            'logo.max'             => 'El logo no debe superar 2MB.',
        ];
    }
}
