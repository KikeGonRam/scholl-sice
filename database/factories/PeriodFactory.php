<?php

namespace Database\Factories;

use App\Models\SchoolYear;
use Illuminate\Database\Eloquent\Factories\Factory;

class PeriodFactory extends Factory
{
    public function definition(): array
    {
        $year = SchoolYear::factory()->create();

        return [
            'school_year_id' => $year->id,
            'school_id' => $year->school_id,
            'name' => 'Periodo ' . $this->faker->numberBetween(1, 6),
            'number' => $this->faker->numberBetween(1, 6),
            'start_date' => now()->subDays(20)->toDateString(),
            'end_date' => now()->addDays(20)->toDateString(),
            'grades_deadline' => now()->addDays(25)->toDateString(),
            'status' => 'active',
            'grades_locked' => false,
        ];
    }
}
