<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeFinal extends Model
{
    use BelongsToSchool, HasFactory;

    protected $table = 'grade_finals';

    protected $fillable = [
        'school_id',
        'student_id',
        'group_subject_id',
        'school_year_id',
        'average_score',
        'literal_grade',
        'is_approved',
    ];

    protected function casts(): array
    {
        return [
            'average_score' => 'decimal:2',
            'is_approved' => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function groupSubject(): BelongsTo
    {
        return $this->belongsTo(GroupSubject::class);
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }
}
