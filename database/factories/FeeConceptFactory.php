<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class FeeConceptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'name' => 'Colegiatura',
            'code' => strtoupper($this->faker->bothify('FEE###')),
            'description' => null,
            'amount' => $this->faker->randomFloat(2, 500, 2500),
            'frequency' => 'monthly',
            'education_levels' => ['secundaria'],
            'is_mandatory' => true,
            'active' => true,
            'auto_generate' => true,
            'due_day' => 5,
            'surcharge_percent' => 0,
        ];
    }
}
