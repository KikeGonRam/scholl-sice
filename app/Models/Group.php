<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Group extends Model
{
    use BelongsToSchool, HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id', 'school_year_id', 'tutor_teacher_id',
        'name', 'grade', 'education_level',
        'shift', 'capacity', 'status', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
        ];
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function tutorTeacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class, 'tutor_teacher_id');
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class)
            ->withPivot(['school_id', 'school_year_id', 'enrolled_at', 'withdrawn_at'])
            ->withTimestamps();
    }

    public function subjects(): BelongsToMany
    {
        return $this->belongsToMany(Subject::class, 'group_subject')
            ->withPivot(['school_id', 'teacher_id', 'weekly_hours', 'status'])
            ->withTimestamps();
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function groupSubjects(): HasMany
    {
        return $this->hasMany(GroupSubject::class);
    }

    public function getDisplayNameAttribute(): string
    {
        $base = trim(($this->grade ? $this->grade . ' ' : '') . $this->name);

        return $base === '' ? (string) $this->id : $base;
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
