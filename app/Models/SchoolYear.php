<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SchoolYear extends Model
{
    use BelongsToSchool, HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id',
        'name',
        'start_date',
        'end_date',
        'period_type',
        'periods_count',
        'education_level',
        'status',
        'is_current',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date'    => 'date',
            'end_date'      => 'date',
            'is_current'    => 'boolean',
            'grades_locked' => 'boolean',
            'periods_count' => 'integer',
        ];
    }

    // ── Relaciones ──────────────────────────────────

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function periods(): HasMany
    {
        return $this->hasMany(Period::class)->orderBy('number');
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class)->orderBy('grade')->orderBy('name');
    }

    public function activePeriod(): HasMany
    {
        return $this->hasMany(Period::class)->where('status', 'active');
    }

    // ── Scopes ──────────────────────────────────────

    public function scopeCurrent($query)
    {
        return $query->where('is_current', true);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // ── Helpers ─────────────────────────────────────

    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }

    public function canBeActivated(): bool
    {
        return in_array($this->status, ['draft']);
    }

    public function canBeClosed(): bool
    {
        return $this->status === 'active';
    }
}
