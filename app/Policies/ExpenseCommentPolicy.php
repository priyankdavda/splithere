<?php

namespace App\Policies;

use App\Models\ExpenseComment;
use App\Models\User;

class ExpenseCommentPolicy
{
    /**
     * Only the person who wrote a comment can delete it.
     */
    public function delete(User $user, ExpenseComment $comment): bool
    {
        $group = $comment->expense->expenseGroup;

        return $group->hasAccess($user) && $comment->user_id === $user->id;
    }
}
