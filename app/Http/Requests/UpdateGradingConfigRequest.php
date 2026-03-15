<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGradingConfigRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasRole('school-admin');
    }

    public function rules(): array
    {
        return [
            'scale_type'             => ['required',
                Rule::in(['numeric_10', 'numeric_100', 'literal'])],
            'min_score'              => ['required', 'numeric', 'min:0'],
            'max_score'              => ['required', 'numeric',
                'gt:min_score'],
            'round_scores'           => ['boolean'],
            'max_absences_alert'     => ['required', 'integer', 'min:1'],
            'max_absences_percent'   => ['required', 'integer',
                'min:1', 'max:100'],
            'block_report_on_debt'   => ['boolean'],
            'rubrics'                => ['nullable', 'array'],
            'rubrics.*.name'         => ['required', 'string', 'max:80'],
            'rubrics.*.weight'       => ['required', 'numeric',
                'min:0', 'max:100'],
            'rubrics.*.sort_order'   => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'scale_type.required'         => 'La escala de calificaciones es obligatoria.',
            'min_score.required'          => 'La calificación mínima es obligatoria.',
            'max_score.gt'                => 'La calificación máxima debe ser mayor a la mínima.',
            'max_absences_alert.required' => 'El número de faltas para alerta es obligatorio.',
        ];
    }
}
