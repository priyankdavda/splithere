<?php

namespace App\Http\Controllers;

use App\Models\ExpenseGroup;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class GroupUserController extends Controller
{
    /**
     * Give another registered account access to the group.
     */
    public function store(Request $request, ExpenseGroup $group): RedirectResponse
    {
        $email = $request->validate([
            'email' => ['required', 'string', 'email'],
        ])['email'];

        $user = User::where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'email' => 'No account uses this email. Ask them to register first, then add them again.',
            ]);
        }

        if ($group->hasAccess($user)) {
            throw ValidationException::withMessages(['email' => "{$user->name} already has access to this group."]);
        }

        $member = $group->addUser($user);

        $group->logActivity('access.granted', "{$user->name} was given access to the group.", [
            'email' => $user->email,
            'member' => $member->name,
        ]);

        $group->notifyUsers([$user], 'Added to a group', "You were added to \"{$group->name}\".", route('groups.show', $group, false), '👥');

        return back()->with('status', "{$user->name} can now open this group.");
    }

    /**
     * Take an account's access away. Their member entry and past expenses stay in the group.
     */
    public function destroy(ExpenseGroup $group, User $user): RedirectResponse
    {
        if ($group->isOwnedBy($user)) {
            return back()->with('error', 'The owner of the group cannot be removed.');
        }

        $group->users()->detach($user->id);
        $group->joinRequests()->where('user_id', $user->id)->delete();
        $group->members()->where('user_id', $user->id)->update(['user_id' => null]);

        $group->logActivity('access.revoked', "{$user->name} no longer has access to the group.", [
            'email' => $user->email,
        ]);

        $group->notifyUsers([$user], 'Removed from a group', "You were removed from \"{$group->name}\".", route('groups.index', [], false), '👋');

        return back()->with('status', "{$user->name} no longer has access.");
    }
}
