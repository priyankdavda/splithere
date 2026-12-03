<?php

namespace App\Policies;

use App\Models\ExpenseComment;
use App\Models\User;

class ExpenseCommentPolicy
{
    /**
     * Whoever wrote a comment can delete it; so can the group owner.
     */
    public function delete(User $user, ExpenseComment $comment): bool
    {
        $group = $comment->expense->expenseGroup;

        return $group->hasAccess($user) && ($comment->user_id === $user->id || $group->isOwnedBy($user));
    }
}
