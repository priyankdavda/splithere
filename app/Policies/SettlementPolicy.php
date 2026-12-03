<?php

namespace App\Policies;

use App\Models\Settlement;
use App\Models\User;

class SettlementPolicy
{
    /**
     * Whoever recorded a payment can delete it; so can the group owner.
     */
    public function delete(User $user, Settlement $settlement): bool
    {
        $group = $settlement->expenseGroup;

        return $group->hasAccess($user) && ($settlement->wasCreatedBy($user) || $group->isOwnedBy($user));
    }
}
