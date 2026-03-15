<?php

namespace App\Domain\Enrollment\Actions;

use App\Models\Student;

class ToggleStudentStatusAction
{
    public function execute(Student $student, ?string $reason = null): Student
    {
        if ($student->status === 'active') {
            $student->update([
                'status'            => 'withdrawn',
                'withdrawal_date'   => now()->toDateString(),
                'withdrawal_reason' => $reason,
            ]);
        } else {
            $student->update([
                'status'            => 'active',
                'withdrawal_date'   => null,
                'withdrawal_reason' => null,
            ]);
        }

        return $student->fresh();
    }
}