<?php

namespace Database\Factories;

use App\Models\ExpenseGroup;
use App\Models\Member;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Member>
 */
class MemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_group_id' => ExpenseGroup::factory(),
            'name' => fake()->unique()->firstName(),
        ];
    }
}
