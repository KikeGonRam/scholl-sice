<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Period extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_year_id',
        'school_id',
        'name',
        'number',
        'start_date',
        'end_date',
        'grades_deadline',
        'status',
        'grades_locked',
    ];

    protected function casts(): array
    {
        return [
            'start_date'      => 'date',
            'end_date'        => 'date',
            'grades_deadline' => 'date',
            'grades_locked'   => 'boolean',
            'number'          => 'integer',
        ];
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    public function isEditable(): bool
    {
        return ! $this->grades_locked;
    }
}
