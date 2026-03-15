<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TeacherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'school_id'        => $this->school_id,
            'user_id'          => $this->user_id,
            'full_name'        => $this->full_name,
            'first_name'       => $this->first_name,
            'last_name'        => $this->last_name,
            'rfc'              => $this->rfc,
            'curp'             => $this->curp,
            'photo'            => $this->photo,
            'photo_url'        => $this->photo_url,
            'specialty'        => $this->specialty,
            'contract_type'    => $this->contract_type,
            'education_levels' => $this->education_levels ?? [],
            'email'            => $this->email,
            'phone'            => $this->phone,
            'address'          => $this->address,
            'city'             => $this->city,
            'state'            => $this->state,
            'postal_code'      => $this->postal_code,
            'status'           => $this->status,
            'withdrawal_date'  => $this->withdrawal_date?->toDateString(),
            'notes'            => $this->notes,
            'subjects_count'   => $this->whenCounted('subjects'),
            'created_at'       => $this->created_at?->toISOString(),
            'deleted_at'       => $this->deleted_at?->toISOString(),
        ];
    }
}
