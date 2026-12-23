<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id',
        'author_id',
        'title',
        'content',
        'type',
        'target_audience',
        'education_levels',
        'group_ids',
        'is_pinned',
        'is_active',
        'published_at',
        'expires_at',
        'views_count',
    ];

    protected function casts(): array
    {
        return [
            'target_audience' => 'array',
            'education_levels' => 'array',
            'group_ids' => 'array',
            'is_pinned' => 'boolean',
            'is_active' => 'boolean',
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public function reads(): HasMany
    {
        return $this->hasMany(AnnouncementRead::class);
    }

    /**
     * Registra que el usuario ya vio estos avisos.
     *
     * @param  iterable<int>  $ids
     */
    public static function markRead(iterable $ids, int $userId): void
    {
        foreach ($ids as $id) {
            AnnouncementRead::firstOrCreate(
                ['announcement_id' => $id, 'user_id' => $userId],
                ['read_at' => now()]
            );
        }
    }

    /** Solo los avisos dirigidos a todos o al público de este usuario. */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        $audience = match (true) {
            $user->hasRole('student') => 'students',
            $user->hasAnyRole(['guardian', 'parent']) => 'parents',
            $user->hasRole('teacher') => 'teachers',
            default => 'staff',
        };

        return $query->where(fn (Builder $q) => $q
            ->whereNull('target_audience')
            ->orWhereJsonLength('target_audience', 0)
            ->orWhereJsonContains('target_audience', 'all')
            ->orWhereJsonContains('target_audience', $audience));
    }

    public function scopePublished($query)
    {
        return $query->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}
