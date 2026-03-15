<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SubjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'school_id'       => $this->school_id,
            'name'            => $this->name,
            'code'            => $this->code,
            'education_level' => $this->education_level,
            'weekly_hours'    => $this->weekly_hours,
            'description'     => $this->description,
            'status'          => $this->status,
            'teachers_count'  => $this->whenCounted('teachers'),
            'groups_count'    => $this->whenCounted('groups'),
            'created_at'      => $this->created_at?->toISOString(),
            'deleted_at'      => $this->deleted_at?->toISOString(),
        ];
    }
}
