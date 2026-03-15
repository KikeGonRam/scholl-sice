<?php

namespace App\Models;

use App\Domain\Shared\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolNotificationSetting extends Model
{
    use BelongsToSchool;

    protected $fillable = [
        'school_id',
        'notify_payment_received',
        'notify_payment_overdue',
        'notify_new_announcement',
        'notify_student_absence',
        'notify_grade_published',
        'parent_notify_grades',
        'parent_notify_absences',
        'parent_notify_payments',
        'parent_notify_announcements',
        'admin_email',
    ];

    protected function casts(): array
    {
        return [
            'notify_payment_received'     => 'boolean',
            'notify_payment_overdue'      => 'boolean',
            'notify_new_announcement'     => 'boolean',
            'notify_student_absence'      => 'boolean',
            'notify_grade_published'      => 'boolean',
            'parent_notify_grades'        => 'boolean',
            'parent_notify_absences'      => 'boolean',
            'parent_notify_payments'      => 'boolean',
            'parent_notify_announcements' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public static function forCurrentSchool(): self
    {
        $school = app('current.school');

        return self::firstOrCreate(
            ['school_id' => $school->id],
            ['admin_email' => $school->email]
        );
    }
}
