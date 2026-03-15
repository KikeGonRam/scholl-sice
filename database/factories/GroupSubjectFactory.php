<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroupSubjectFactory extends Factory
{
    public function definition(): array
    {
        $group = Group::factory()->create();
        $subject = Subject::factory()->create(['school_id' => $group->school_id]);

        return [
            'school_id' => $group->school_id,
            'group_id' => $group->id,
            'subject_id' => $subject->id,
            'teacher_id' => null,
            'weekly_hours' => 4,
            'status' => 'active',
        ];
    }
}
