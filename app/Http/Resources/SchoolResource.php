<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SchoolResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'slug'             => $this->slug,
            'cct'              => $this->cct,
            'logo'             => $this->logo,
            'logo_url'         => $this->logo
                                    ? asset('storage/' . $this->logo)
                                    : null,
            'phone'            => $this->phone,
            'email'            => $this->email,
            'address'          => $this->address,
            'city'             => $this->city,
            'state'            => $this->state,
            'postal_code'      => $this->postal_code,
            'website'          => $this->website,
            'director_name'    => $this->director_name,
            'education_levels' => $this->education_levels ?? [],
            'plan'             => $this->plan,
            'max_students'     => $this->max_students,
            'active'           => $this->active,
            'settings'         => $this->settings,
            'created_at'       => $this->created_at?->toISOString(),
            'updated_at'       => $this->updated_at?->toISOString(),
            'deleted_at'       => $this->deleted_at?->toISOString(),
            'users_count'      => $this->whenCounted('users'),
            'students_count'   => $this->whenCounted('students'),
        ];
    }
}
