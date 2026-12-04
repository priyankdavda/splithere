<?php

namespace App\Policies;

use App\Models\Settlement;
use App\Models\User;

class SettlementPolicy
{
    /**
     * Only the person who recorded a payment can delete it, not even the group owner.
     */
    public function delete(User $user, Settlement $settlement): bool
    {
        $group = $settlement->expenseGroup;

        return $group->hasAccess($user) && $settlement->canBeDeletedBy($user, $group->isOwnedBy($user));
    }
}
