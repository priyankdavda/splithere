<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;

class ExpensePolicy
{
    /**
     * Whoever entered an expense can edit it; so can the group owner.
     */
    public function update(User $user, Expense $expense): bool
    {
        $group = $expense->expenseGroup;

        return $group->hasAccess($user) && ($expense->wasCreatedBy($user) || $group->isOwnedBy($user));
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $this->update($user, $expense);
    }
}
