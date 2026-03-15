<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'school_id' => function (array $attributes) {
                return Invoice::find($attributes['invoice_id'])?->school_id;
            },
            'registered_by' => null,
            'receipt_number' => strtoupper($this->faker->bothify('RCPT-######')),
            'amount' => $this->faker->randomFloat(2, 100, 3000),
            'payment_method' => $this->faker->randomElement(['cash', 'transfer', 'card']),
            'paid_at' => $this->faker->dateTimeBetween('-60 days', 'now')->format('Y-m-d'),
            'reference' => null,
            'notes' => null,
        ];
    }
}
