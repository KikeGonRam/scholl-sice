<?php

namespace Database\Factories;

use App\Models\FeeConcept;
use App\Models\School;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        $total = $this->faker->randomFloat(2, 500, 5000);
        $paid  = $this->faker->randomFloat(2, 0, $total);
        $status = match (true) {
            $paid >= $total                           => 'paid',
            $paid > 0                                 => 'partial',
            $this->faker->boolean(20)                 => 'overdue',
            default                                   => 'pending',
        };

        return [
            'school_id'      => School::factory(),
            'student_id'     => Student::factory(),
            'fee_concept_id' => FeeConcept::factory(),
            'folio'          => 'F' . date('Y') . '-'
                . $this->faker->unique()->numerify('#####'),
            'subtotal'       => $total,
            'discount_amount'=> 0,
            'surcharge_amount'=> 0,
            'total'          => $total,
            'paid_amount'    => $paid,
            'due_date'       => $this->faker->dateTimeBetween(
                '-3 months', '+3 months'
            )->format('Y-m-d'),
            'issue_date'     => now()->format('Y-m-d'),
            'status'         => $status,
        ];
    }
}
