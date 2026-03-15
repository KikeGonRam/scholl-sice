<?php

namespace Database\Factories;

use App\Models\GroupSubject;
use App\Models\Period;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class GradeFactory extends Factory
{
    public function definition(): array
    {
        $score = $this->faker->randomFloat(1, 4, 10);

        return [
            'school_id'        => 1,
            'student_id'       => Student::factory(),
            'group_subject_id' => GroupSubject::factory(),
            'period_id'        => Period::factory(),
            'final_score'      => $score,
            'is_approved'      => $score >= 6,
            'rubric_scores'    => [],
            'is_locked'        => false,
        ];
    }
}
