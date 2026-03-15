<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class FeeConceptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'code'              => $this->code,
            'description'       => $this->description,
            'amount'            => $this->amount,
            'frequency'         => $this->frequency,
            'education_levels'  => $this->education_levels,
            'is_mandatory'      => $this->is_mandatory,
            'active'            => $this->active,
            'auto_generate'     => $this->auto_generate,
            'due_day'           => $this->due_day,
            'surcharge_percent' => $this->surcharge_percent,
        ];
    }
}
