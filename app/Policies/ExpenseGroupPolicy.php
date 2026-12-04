<?php

namespace App\Policies;

use App\Models\ExpenseGroup;
use App\Models\User;

class ExpenseGroupPolicy
{
    /**
     * Anyone with access to a group can open it and work with its expenses, members and payments.
     */
    public function view(User $user, ExpenseGroup $group): bool
    {
        return $group->hasAccess($user);
    }

    /**
     * Only the person who created the group can change its name, description or currency.
     */
    public function update(User $user, ExpenseGroup $group): bool
    {
        return $group->isOwnedBy($user);
    }

    /**
     * Only the owner can delete the group.
     */
    public function delete(User $user, ExpenseGroup $group): bool
    {
        return $group->isOwnedBy($user);
    }

    /**
     * Only the owner can share the group with other accounts or take access away.
     */
    public function manageAccess(User $user, ExpenseGroup $group): bool
    {
        return $group->isOwnedBy($user);
    }
}
