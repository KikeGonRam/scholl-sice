<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MessageThread extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'subject', 'participant_ids', 'last_message_at'];

    protected function casts(): array
    {
        return [
            'participant_ids' => 'array',
            'last_message_at' => 'datetime',
        ];
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class, 'thread_id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class, 'thread_id')->latestOfMany();
    }

    public function scopeForParticipant(Builder $query, int $userId): Builder
    {
        return $query->whereJsonContains('participant_ids', $userId);
    }

    public function hasParticipant(int $userId): bool
    {
        return in_array($userId, $this->participant_ids ?? [], true);
    }
}
