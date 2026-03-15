<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Guardian extends Model
{
    use BelongsToSchool, HasFactory;

    protected $fillable = [
        'school_id', 'student_id', 'user_id',
        'first_name', 'last_name', 'relationship',
        'email', 'phone', 'phone_alt',
        'occupation', 'is_primary', 'has_portal_access',
    ];

    protected function casts(): array
    {
        return [
            'is_primary'         => 'boolean',
            'has_portal_access'  => 'boolean',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}