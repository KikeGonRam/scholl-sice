<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class SubjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => $this->faker->unique()->word(),
            'code' => strtoupper($this->faker->bothify('SUB###')),
            'education_level' => 'secundaria',
            'weekly_hours' => $this->faker->numberBetween(3, 6),
            'description' => null,
            'status' => 'active',
        ];
    }
}
