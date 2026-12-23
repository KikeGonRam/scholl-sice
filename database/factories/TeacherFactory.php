<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class TeacherFactory extends Factory
{
    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'user_id' => null,
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'specialty' => $this->faker->randomElement(['Matemáticas', 'Español', 'Ciencias']),
            'contract_type' => $this->faker->randomElement(['base', 'interino', 'hora-clase']),
            'education_levels' => ['secundaria'],
            'status' => 'active',
        ];
    }
}
