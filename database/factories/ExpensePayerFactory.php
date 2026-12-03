<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\ExpensePayer;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpensePayer>
 */
class ExpensePayerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_id' => Expense::factory(),
            'member_id' => Member::factory(),
            'amount' => fake()->randomFloat(2, 50, 5000),
        ];
    }
}
