<?php

namespace Database\Factories;

use App\Models\ExpenseGroup;
use App\Models\JoinRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<JoinRequest>
 */
class JoinRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'expense_group_id' => ExpenseGroup::factory(),
            'user_id' => User::factory(),
            'status' => JoinRequest::STATUS_PENDING,
        ];
    }

    public function declined(): static
    {
        return $this->state(['status' => JoinRequest::STATUS_DECLINED]);
    }
}
