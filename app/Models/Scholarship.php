<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Scholarship extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id', 'student_id', 'fee_concept_id',
        'name', 'discount_percent', 'fixed_discount',
        'start_date', 'end_date', 'active', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'decimal:2',
            'fixed_discount'   => 'decimal:2',
            'start_date'       => 'date',
            'end_date'         => 'date',
            'active'           => 'boolean',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeConcept(): BelongsTo
    {
        return $this->belongsTo(FeeConcept::class);
    }

    public function isActiveOn(string $date): bool
    {
        return $this->active
            && $this->start_date->lte($date)
            && (is_null($this->end_date) || $this->end_date->gte($date));
    }
}
