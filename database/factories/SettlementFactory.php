<?php

namespace Database\Factories;

use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\Settlement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Settlement>
 */
class SettlementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_group_id' => ExpenseGroup::factory(),
            'from_member_id' => fn (array $attributes) => Member::factory()
                ->create(['expense_group_id' => $attributes['expense_group_id']])
                ->id,
            'to_member_id' => fn (array $attributes) => Member::factory()
                ->create(['expense_group_id' => $attributes['expense_group_id']])
                ->id,
            'amount' => fake()->randomFloat(2, 10, 1000),
            'settled_on' => fake()->dateTimeBetween('-1 month')->format('Y-m-d'),
            'note' => null,
        ];
    }
}
