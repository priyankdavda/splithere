<?php

namespace Database\Factories;

use App\Models\ActivityLog;
use App\Models\ExpenseGroup;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ActivityLog>
 */
class ActivityLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_group_id' => ExpenseGroup::factory(),
            'action' => 'expense.created',
            'description' => fake()->sentence(),
            'properties' => null,
        ];
    }
}
