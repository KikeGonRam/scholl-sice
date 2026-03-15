<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchoolYearResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'school_id'       => $this->school_id,
            'name'            => $this->name,
            'start_date'      => $this->start_date?->toDateString(),
            'end_date'        => $this->end_date?->toDateString(),
            'period_type'     => $this->period_type,
            'periods_count'   => $this->periods_count,
            'education_level' => $this->education_level,
            'status'          => $this->status,
            'is_current'      => $this->is_current,
            'notes'           => $this->notes,
            'is_editable'     => $this->isEditable(),
            'can_activate'    => $this->canBeActivated(),
            'can_close'       => $this->canBeClosed(),
            'created_at'      => $this->created_at?->toISOString(),
            'deleted_at'      => $this->deleted_at?->toISOString(),
            'periods'         => PeriodResource::collection(
                                     $this->whenLoaded('periods')
                                 ),
        ];
    }
}
