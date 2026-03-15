<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class SchoolFactory extends Factory
{
    public function definition(): array
    {
        $name = $this->faker->company() . ' '
              . $this->faker->randomElement([
                    'Institute', 'Academy', 'College',
                    'School', 'Centro Educativo',
                ]);

        return [
            'name'          => $name,
            'slug'          => Str::slug($name) . '-'
                             . $this->faker->unique()->randomNumber(4),
            'cct'           => strtoupper(
                $this->faker->lexify('??')
                . $this->faker->numerify('######')
                . $this->faker->lexify('?')
            ),
            'email'         => $this->faker->companyEmail(),
            'phone'         => $this->faker->phoneNumber(),
            'address'       => $this->faker->streetAddress(),
            'city'          => $this->faker->city(),
            'state'         => $this->faker->state(),
            'postal_code'   => $this->faker->postcode(),
            'director_name' => $this->faker->name(),
            'education_levels' => $this->faker->randomElements(
                ['primaria','secundaria','preparatoria'],
                $this->faker->numberBetween(1, 3)
            ),
            'plan'          => $this->faker->randomElement([
                'basic', 'professional', 'enterprise',
            ]),
            'max_students'  => $this->faker->randomElement([
                200, 500, 1000, 2000,
            ]),
            'active'        => true,
        ];
    }
}
