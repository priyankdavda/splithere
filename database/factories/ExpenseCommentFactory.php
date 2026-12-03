<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\ExpenseComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseComment>
 */
class ExpenseCommentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_id' => Expense::factory(),
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
        ];
    }
}
