<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'school_id'        => $this->school_id,
            'school_year_id'   => $this->school_year_id,
            'tutor_teacher_id' => $this->tutor_teacher_id,
            'name'             => $this->name,
            'grade'            => $this->grade,
            'display_name'     => $this->display_name,
            'education_level'  => $this->education_level,
            'shift'            => $this->shift,
            'capacity'         => $this->capacity,
            'status'           => $this->status,
            'notes'            => $this->notes,
            'school_year_name' => $this->whenLoaded('schoolYear', fn () => $this->schoolYear?->name),
            'tutor_name'       => $this->whenLoaded('tutorTeacher', fn () => $this->tutorTeacher?->full_name),
            'students_count'   => $this->whenCounted('students'),
            'subjects_count'   => $this->whenCounted('subjects'),
            'created_at'       => $this->created_at?->toISOString(),
            'deleted_at'       => $this->deleted_at?->toISOString(),
        ];
    }
}
