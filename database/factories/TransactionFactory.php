<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'last4' => $this->faker->numerify('####'),
            'currency' => $this->faker->randomElement(Currency::cases()),
            'amount' => $this->faker->randomFloat(2, 1, 1000),
            'type' => $this->faker->randomElement(TransactionType::cases()),
            'status' => $this->faker->randomElement(TransactionStatus::cases()),
            'transaction_date' => $this->faker->dateTimeThisYear(),
        ];
    }
}
