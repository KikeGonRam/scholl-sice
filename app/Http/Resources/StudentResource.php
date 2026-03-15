<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'school_id'         => $this->school_id,
            'full_name'         => $this->full_name,
            'first_name'        => $this->first_name,
            'last_name'         => $this->last_name,
            'curp'              => $this->curp,
            'birth_date'        => $this->birth_date?->toDateString(),
            'age'               => $this->age,
            'gender'            => $this->gender,
            'photo'             => $this->photo,
            'photo_url'         => $this->photo_url,
            'email'             => $this->email,
            'phone'             => $this->phone,
            'address'           => $this->address,
            'city'              => $this->city,
            'state'             => $this->state,
            'postal_code'       => $this->postal_code,
            'enrollment_number' => $this->enrollment_number,
            'education_level'   => $this->education_level,
            'grade'             => $this->grade,
            'group'             => $this->group,
            'status'            => $this->status,
            'withdrawal_date'   => $this->withdrawal_date?->toDateString(),
            'withdrawal_reason' => $this->withdrawal_reason,
            'documents'         => $this->documents ?? [],
            'notes'             => $this->notes,
            'created_at'        => $this->created_at?->toISOString(),
            'deleted_at'        => $this->deleted_at?->toISOString(),
            'guardians'         => GuardianResource::collection(
                                       $this->whenLoaded('guardians')
                                   ),
        ];
    }
}