<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use BelongsToSchool, HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id', 'user_id',
        'first_name', 'last_name', 'curp',
        'birth_date', 'gender', 'photo',
        'email', 'phone',
        'address', 'city', 'state', 'postal_code',
        'enrollment_number', 'education_level',
        'grade', 'group', 'status',
        'withdrawal_date', 'withdrawal_reason',
        'documents', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'withdrawal_date' => 'date',
            'documents' => 'array',
        ];
    }

    // ── Accessors ───────────────────────────────────

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo
            ? asset('storage/'.$this->photo)
            : null;
    }

    public function getAgeAttribute(): ?int
    {
        return $this->birth_date?->age;
    }

    // ── Relaciones ──────────────────────────────────

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class)->orderByDesc('is_primary');
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(
            Group::class,
            'group_student'
        )
            ->withPivot(['school_year_id', 'enrolled_at', 'withdrawn_at'])
            ->withTimestamps();
    }

    public function gradeFinals(): HasMany
    {
        return $this->hasMany(GradeFinal::class);
    }

    public function primaryGuardian(): HasMany
    {
        return $this->hasMany(Guardian::class)->where('is_primary', true);
    }

    // ── Scopes ──────────────────────────────────────

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function scopeByLevel($query, string $level)
    {
        return $query->where('education_level', $level);
    }

    // ── Helpers ─────────────────────────────────────

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
