<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class FeeConcept extends Model
{
    use BelongsToSchool, HasFactory, SoftDeletes;

    protected $fillable = [
        'school_id', 'name', 'code', 'description',
        'amount', 'frequency', 'education_levels',
        'is_mandatory', 'active', 'auto_generate',
        'due_day', 'surcharge_percent',
    ];

    protected function casts(): array
    {
        return [
            'amount'            => 'decimal:2',
            'surcharge_percent' => 'decimal:2',
            'education_levels'  => 'array',
            'is_mandatory'      => 'boolean',
            'active'            => 'boolean',
            'auto_generate'     => 'boolean',
            'due_day'           => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function scholarships(): HasMany
    {
        return $this->hasMany(Scholarship::class);
    }

    public function scopeActive($query)
    {
        return $query->where('active', true);
    }
}
