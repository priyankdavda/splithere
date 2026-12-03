<?php

namespace App\Http\Controllers;

use App\Models\ExpenseGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GroupInviteController extends Controller
{
    /**
     * Any member can switch the invite link on so they can share it. Replacing a link that already exists
     * (which kills the old one) is up to the owner.
     */
    public function store(Request $request, ExpenseGroup $group): RedirectResponse
    {
        $replacing = $group->invite_token !== null;

        abort_if($replacing && ! $request->user()->can('manageAccess', $group), 403);

        $group->refreshInviteToken();

        $group->logActivity('invite.created', $replacing ? 'The invite link was replaced.' : 'The invite link was switched on.');

        return back()->with('status', $replacing ? 'New invite link created. The old one no longer works.' : 'Invite link is on.');
    }

    public function destroy(ExpenseGroup $group): RedirectResponse
    {
        $group->disableInvite();

        $group->logActivity('invite.disabled', 'The invite link was switched off.');

        return back()->with('status', 'Invite link is off.');
    }
}
