<?php

namespace Database\Factories;

use App\Models\School;
use Illuminate\Database\Eloquent\Factories\Factory;

class StudentFactory extends Factory
{
    public function definition(): array
    {
        $gender = $this->faker->randomElement(['male', 'female']);
        $level  = $this->faker->randomElement([
            'primaria', 'secundaria', 'preparatoria',
        ]);
        $grade  = match ($level) {
            'primaria'     => $this->faker->randomElement([
                '1°','2°','3°','4°','5°','6°']),
            'secundaria'   => $this->faker->randomElement(['1°','2°','3°']),
            'preparatoria' => $this->faker->randomElement(['1°','2°','3°']),
            default        => '1°',
        };

        return [
            'school_id'        => School::factory(),
            'first_name'       => $gender === 'male'
                ? $this->faker->firstNameMale()
                : $this->faker->firstNameFemale(),
            'last_name'        => $this->faker->lastName()
                . ' ' . $this->faker->lastName(),
            'curp'             => strtoupper(
                $this->faker->lexify('????')
                . $this->faker->numerify('######')
                . $this->faker->randomElement(['H','M'])
                . $this->faker->lexify('?????')
                . $this->faker->lexify('??')
            ),
            'birth_date'       => $this->faker->dateTimeBetween(
                '-18 years', '-5 years'
            )->format('Y-m-d'),
            'gender'           => $gender,
            'email'            => $this->faker->optional()->safeEmail(),
            'phone'            => $this->faker->optional()->phoneNumber(),
            'address'          => $this->faker->optional()->streetAddress(),
            'city'             => $this->faker->city(),
            'state'            => $this->faker->state(),
            'enrollment_number'=> $this->faker->unique()->numerify('####-#####'),
            'education_level'  => $level,
            'grade'            => $grade,
            'group'            => $this->faker->randomElement(['A','B','C']),
            'status'           => $this->faker->randomElement([
                'active','active','active','withdrawn',
            ]),
        ];
    }
}
