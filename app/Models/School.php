<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class School extends Model
{
    use HasFactory, SoftDeletes;

    protected $appends = ['logo_url'];

    protected $fillable = [
        'name',
        'slug',
        'cct',
        'logo',
        'phone',
        'email',
        'address',
        'city',
        'state',
        'postal_code',
        'website',
        'director_name',
        'education_levels',
        'plan',
        'max_students',
        'active',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'education_levels' => 'array',
            'settings' => 'array',
            'active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (School $school) {
            if (empty($school->slug)) {
                $school->slug = Str::slug($school->name);
            }
        });
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function schoolYears(): HasMany
    {
        return $this->hasMany(SchoolYear::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(Teacher::class);
    }

    public function gradingConfig(): HasOne
    {
        return $this->hasOne(GradingConfig::class);
    }

    public function gradeRubrics(): HasMany
    {
        return $this->hasMany(GradeRubric::class);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo ? asset('storage/'.$this->logo) : null;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
