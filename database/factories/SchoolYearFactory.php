<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class SchoolYearFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->startOfYear()->subMonths(4);
        $end = (clone $start)->addMonths(10);

        return [
            'school_id' => School::factory(),
            'name' => $start->format('Y') . '-' . $end->format('Y'),
            'start_date' => $start->toDateString(),
            'end_date' => $end->toDateString(),
            'period_type' => $this->faker->randomElement(['bimestral','trimestral','semestral']),
            'periods_count' => 6,
            'education_level' => 'secundaria',
            'status' => 'active',
            'is_current' => true,
        ];
    }
}
