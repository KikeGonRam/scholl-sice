<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $fillable = ['thread_id', 'sender_id', 'body', 'read_by'];

    protected function casts(): array
    {
        return ['read_by' => 'array'];
    }

    public function thread(): BelongsTo
    {
        return $this->belongsTo(MessageThread::class, 'thread_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    /** Mensajes que otra persona envió y este usuario aún no abre. */
    public function scopeUnreadBy(Builder $query, int $userId): Builder
    {
        return $query
            ->where('sender_id', '!=', $userId)
            ->where(fn (Builder $q) => $q
                ->whereNull('read_by')
                ->orWhereJsonDoesntContain('read_by', $userId));
    }

    public function markReadBy(int $userId): void
    {
        $readBy = $this->read_by ?? [];

        if ($this->sender_id !== $userId && ! in_array($userId, $readBy, true)) {
            $this->update(['read_by' => [...$readBy, $userId]]);
        }
    }
}
