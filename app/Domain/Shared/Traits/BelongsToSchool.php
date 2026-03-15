<?php

namespace App\Domain\Shared\Traits;

use App\Models\School;
use App\Scopes\SchoolScope;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope());

        static::creating(function ($model) {
            if (empty($model->school_id)) {
                $school = app()->bound('current.school')
                    ? app('current.school')
                    : null;
                if ($school) {
                    $model->school_id = $school->id;
                }
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
