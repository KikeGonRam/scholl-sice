<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnnouncementResource extends JsonResource
{
    private const TYPES = [
        'general' => 'General',
        'academic' => 'Académico',
        'administrative' => 'Administrativo',
        'event' => 'Evento',
        'urgent' => 'Urgente',
    ];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'content' => $this->content,
            'type' => $this->type,
            'type_label' => self::TYPES[$this->type] ?? $this->type,
            'is_pinned' => $this->is_pinned,
            'published_at' => $this->published_at?->toISOString(),
            'author' => $this->whenLoaded('author', fn () => $this->author?->only('id', 'name')),
            'is_read' => $this->whenLoaded('reads', fn () => $this->reads->isNotEmpty()),
        ];
    }
}
