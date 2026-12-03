<?php

namespace Database\Factories;

use App\Models\ExpenseGroup;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseGroup>
 */
class ExpenseGroupFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(2, true),
            'description' => fake()->sentence(),
            'currency' => '₹',
        ];
    }

    /**
     * Give the user access to the group as its owner.
     */
    public function ownedBy(User $user): static
    {
        return $this->afterCreating(
            fn (ExpenseGroup $group) => $group->users()->attach($user->id, ['role' => ExpenseGroup::ROLE_OWNER])
        );
    }

    /**
     * Give the user access to the group as an ordinary participant.
     */
    public function sharedWith(User $user): static
    {
        return $this->afterCreating(
            fn (ExpenseGroup $group) => $group->users()->attach($user->id, ['role' => ExpenseGroup::ROLE_MEMBER])
        );
    }
}
