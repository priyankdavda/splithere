<?php

namespace App\Http\Controllers;

use App\Models\ExpenseGroup;
use App\Models\JoinRequest;
use Illuminate\Http\RedirectResponse;

class JoinRequestController extends Controller
{
    /**
     * The owner lets the person in: they become a member of the group.
     */
    public function accept(ExpenseGroup $group, JoinRequest $joinRequest): RedirectResponse
    {
        $user = $joinRequest->user;

        if ($joinRequest->isPending() && ! $group->hasAccess($user)) {
            $member = $group->addUser($user);

            $group->logActivity('join.accepted', "{$user->name} was accepted into the group.", [
                'email' => $user->email,
                'member' => $member->name,
            ]);

            $group->notifyUsers([$user], 'You are in!', "The owner accepted you into \"{$group->name}\".", route('groups.show', $group, false), '✅');

            return back()->with('status', "{$user->name} is now in the group.");
        }

        return back()->with('error', 'That request is no longer waiting for an answer.');
    }

    public function decline(ExpenseGroup $group, JoinRequest $joinRequest): RedirectResponse
    {
        if (! $joinRequest->isPending()) {
            return back()->with('error', 'That request is no longer waiting for an answer.');
        }

        $joinRequest->update(['status' => JoinRequest::STATUS_DECLINED]);

        $group->logActivity('join.declined', "{$joinRequest->user->name}'s request to join was declined.", [
            'email' => $joinRequest->user->email,
        ]);

        $group->notifyUsers([$joinRequest->user], 'Request declined', "The owner did not accept your request to join \"{$group->name}\".", route('groups.join.show', $group->invite_token ?? 'closed', false), '🚫');

        return back()->with('status', "{$joinRequest->user->name}'s request was declined.");
    }
}
