<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use App\Support\SchoolRoles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupSubject extends Model
{
    use BelongsToSchool, HasFactory;

    protected $table = 'group_subject';

    protected $fillable = [
        'school_id',
        'group_id',
        'subject_id',
        'teacher_id',
        'weekly_hours',
        'status',
    ];

    /** Materias donde el usuario puede capturar: el docente, solo las suyas. */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->when(
            SchoolRoles::isOnlyTeacher($user),
            fn (Builder $q) => $q->whereHas('teacher', fn (Builder $t) => $t->where('user_id', $user->id))
        );
    }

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
}
