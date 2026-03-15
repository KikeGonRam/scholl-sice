<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Schedule extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id', 'group_id', 'subject_id', 'teacher_id',
        'day_of_week', 'start_time', 'end_time',
        'classroom', 'status',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function getTimeRangeAttribute(): string
    {
        return substr((string) $this->start_time, 0, 5)
            . ' - '
            . substr((string) $this->end_time, 0, 5);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
