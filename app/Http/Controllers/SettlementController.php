<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSettlementRequest;
use App\Models\ExpenseGroup;
use App\Models\Settlement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SettlementController extends Controller implements HasMiddleware
{
    /**
     * @return list<Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:delete,settlement', only: ['destroy']),
        ];
    }

    public function create(ExpenseGroup $group): View
    {
        return view('settlements.create', [
            'group' => $group,
            'members' => $group->members->filter(
                fn ($member): bool => $member->user_id !== null || in_array($member->id, [request()->integer('from'), request()->integer('to')], true)
            )->values(),
        ]);
    }

    public function store(StoreSettlementRequest $request, ExpenseGroup $group): RedirectResponse
    {
        $settlement = $group->settlements()->create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);
        $settlement->load(['fromMember', 'toMember']);

        $group->logActivity(
            'settlement.created',
            "{$settlement->fromMember->name} paid {$group->formatMoney($settlement->amount)} to {$settlement->toMember->name}.",
            [
                'from' => $settlement->fromMember->name,
                'to' => $settlement->toMember->name,
                'amount' => (string) $settlement->amount,
                'date' => $settlement->settled_on->toDateString(),
                'note' => $settlement->note,
            ],
        );

        $group->notifyUsers(
            collect([$settlement->fromMember->user, $settlement->toMember->user])->filter(),
            'Payment recorded in '.$group->name,
            "{$settlement->fromMember->name} paid {$group->formatMoney($settlement->amount)} to {$settlement->toMember->name}.",
            route('groups.show', $group, false),
            '💸',
        );

        return redirect()->route('groups.show', $group)->with('status', 'Payment recorded.');
    }

    public function destroy(ExpenseGroup $group, Settlement $settlement): RedirectResponse
    {
        $settlement->load(['fromMember', 'toMember']);

        $description = "Payment of {$group->formatMoney($settlement->amount)} from {$settlement->fromMember->name} to {$settlement->toMember->name} was deleted.";

        $settlement->delete();

        $group->logActivity('settlement.deleted', $description);

        return redirect()->route('groups.show', $group)->with('status', 'Payment deleted.');
    }
}
