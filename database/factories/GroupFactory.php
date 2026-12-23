<?php

namespace Database\Factories;

use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Database\Eloquent\Factories\Factory;

class GroupFactory extends Factory
{
    public function definition(): array
    {
        $school = School::factory()->create();
        $year = SchoolYear::factory()->create(['school_id' => $school->id]);

        return [
            'school_id' => $school->id,
            'school_year_id' => $year->id,
            'tutor_teacher_id' => null,
            'name' => $this->faker->randomElement(['A', 'B', 'C']),
            'grade' => $this->faker->randomElement(['1°', '2°', '3°']),
            'education_level' => 'secundaria',
            'shift' => 'morning',
            'capacity' => 40,
            'status' => 'active',
            'notes' => null,
        ];
    }
}
