<?php

namespace Database\Factories;

use App\Models\Group;
use App\Models\Period;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id'  => 1,
            'student_id' => Student::factory(),
            'group_id'   => Group::factory(),
            'period_id'  => Period::factory(),
            'date'       => $this->faker->dateTimeBetween(
                '-6 months', 'now'
            )->format('Y-m-d'),
            'status'     => $this->faker->randomElement([
                'present','present','present',
                'present','absent','late','justified',
            ]),
        ];
    }
}
