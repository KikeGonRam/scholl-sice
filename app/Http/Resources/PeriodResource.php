<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PeriodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'school_year_id'  => $this->school_year_id,
            'name'            => $this->name,
            'number'          => $this->number,
            'start_date'      => $this->start_date?->toDateString(),
            'end_date'        => $this->end_date?->toDateString(),
            'grades_deadline' => $this->grades_deadline?->toDateString(),
            'status'          => $this->status,
            'grades_locked'   => $this->grades_locked,
            'created_at'      => $this->created_at?->toISOString(),
        ];
    }
}
