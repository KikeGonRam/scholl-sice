<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GuardianResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'student_id'        => $this->student_id,
            'first_name'        => $this->first_name,
            'last_name'         => $this->last_name,
            'full_name'         => $this->full_name,
            'relationship'      => $this->relationship,
            'email'             => $this->email,
            'phone'             => $this->phone,
            'phone_alt'         => $this->phone_alt,
            'occupation'        => $this->occupation,
            'is_primary'        => $this->is_primary,
            'has_portal_access' => $this->has_portal_access,
            'created_at'        => $this->created_at?->toISOString(),
        ];
    }
}