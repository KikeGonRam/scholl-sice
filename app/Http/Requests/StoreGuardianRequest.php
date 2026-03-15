<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuardianRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole([
            'school-admin', 'coordinator', 'secretary',
        ]);
    }

    public function rules(): array
    {
        return [
            'first_name'        => ['required', 'string', 'max:80'],
            'last_name'         => ['required', 'string', 'max:80'],
            'relationship'      => ['required', Rule::in([
                'madre','padre','tutor','abuelo','otro',
            ])],
            'email'             => ['nullable', 'email', 'max:150'],
            'phone'             => ['nullable', 'string', 'max:20'],
            'phone_alt'         => ['nullable', 'string', 'max:20'],
            'occupation'        => ['nullable', 'string', 'max:100'],
            'is_primary'        => ['boolean'],
            'has_portal_access' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required'   => 'El nombre del tutor es obligatorio.',
            'last_name.required'    => 'El apellido del tutor es obligatorio.',
            'relationship.required' => 'El parentesco es obligatorio.',
            'relationship.in'       => 'El parentesco seleccionado no es válido.',
        ];
    }
}