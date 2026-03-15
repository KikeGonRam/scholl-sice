<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolGeneralRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('school-admin');
    }

    public function rules(): array
    {
        $school = app('current.school');

        return [
            'name'          => ['required', 'string', 'max:150'],
            'cct'           => ['nullable', 'string', 'max:20'],
            'phone'         => ['nullable', 'string', 'max:20'],
            'email'         => ['nullable', 'email', 'max:150'],
            'address'       => ['nullable', 'string', 'max:255'],
            'city'          => ['nullable', 'string', 'max:100'],
            'state'         => ['nullable', 'string', 'max:100'],
            'postal_code'   => ['nullable', 'string', 'max:10'],
            'website'       => ['nullable', 'url', 'max:255'],
            'director_name' => ['nullable', 'string', 'max:150'],
            'logo'          => ['nullable', 'image',
                'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'El nombre de la escuela es obligatorio.',
            'email.email'   => 'Ingresa un correo electrónico válido.',
            'website.url'   => 'Ingresa una URL válida (incluye https://).',
            'logo.image'    => 'El logo debe ser una imagen.',
            'logo.max'      => 'El logo no debe superar 2MB.',
        ];
    }
}
