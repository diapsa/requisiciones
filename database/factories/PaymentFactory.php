<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentType;
use App\Models\Payment;
use App\Models\Requisition;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    /**
     * An advance deposited by transfer, without a proof file.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requisition_id' => Requisition::factory(),
            'type' => PaymentType::Advance,
            'payment_method' => PaymentMethod::Transfer,
            'paid_on' => now()->toDateString(),
            'amount' => fake()->randomFloat(2, 500, 10000),
            'reference' => fake()->numerify('########'),
        ];
    }
}
