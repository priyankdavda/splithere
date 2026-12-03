<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Expense>
 */
class ExpenseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_group_id' => ExpenseGroup::factory(),
            'paid_by_member_id' => fn (array $attributes) => Member::factory()
                ->create(['expense_group_id' => $attributes['expense_group_id']])
                ->id,
            'title' => fake()->words(2, true),
            'amount' => fake()->randomFloat(2, 50, 5000),
            'expense_date' => fake()->dateTimeBetween('-1 month')->format('Y-m-d'),
            'category' => fake()->randomElement(['Food', 'Stay', 'Travel', 'Fuel']),
            'notes' => null,
            'split_type' => Expense::SPLIT_EQUAL,
        ];
    }
}
