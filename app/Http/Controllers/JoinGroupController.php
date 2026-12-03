<?php

namespace App\Http\Controllers;

use App\Models\ExpenseGroup;
use App\Models\JoinRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class JoinGroupController extends Controller
{
    /**
     * Landing page of an invite link. It shows the state of the visitor's own request,
     * since the group owner has to accept anyone before they become a member.
     */
    public function show(Request $request, string $token): View|RedirectResponse
    {
        $group = $this->groupFor($token);

        if ($group->hasAccess($request->user())) {
            return redirect()->route('groups.show', $group);
        }

        return view('groups.join', [
            'group' => $group,
            'token' => $token,
            'joinRequest' => $group->joinRequests()->where('user_id', $request->user()->id)->first(),
            'owner' => $group->users()->wherePivot('role', ExpenseGroup::ROLE_OWNER)->first(),
        ]);
    }

    /**
     * Ask the owner to let the signed-in user in. Asking twice changes nothing; a declined request stays declined.
     */
    public function store(Request $request, string $token): RedirectResponse
    {
        $group = $this->groupFor($token);
        $user = $request->user();

        if ($group->hasAccess($user)) {
            return redirect()->route('groups.show', $group);
        }

        $joinRequest = $group->joinRequests()->firstOrCreate(
            ['user_id' => $user->id],
            ['status' => JoinRequest::STATUS_PENDING],
        );

        if ($joinRequest->wasRecentlyCreated) {
            $group->logActivity('join.requested', "{$user->name} asked to join the group.", ['email' => $user->email]);
            $group->notifyUsers(
                $group->users()->wherePivot('role', ExpenseGroup::ROLE_OWNER)->get(),
                'New join request',
                "{$user->name} wants to join \"{$group->name}\".",
                route('groups.show', $group, false).'#people',
                '🙋',
            );
        }

        return redirect()->route('groups.join.show', $token);
    }

    private function groupFor(string $token): ExpenseGroup
    {
        return ExpenseGroup::where('invite_token', $token)->firstOrFail();
    }
}
