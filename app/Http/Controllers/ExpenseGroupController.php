<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseGroupRequest;
use App\Models\ExpenseGroup;
use App\Models\JoinRequest;
use App\Services\GroupBalances;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;

class ExpenseGroupController extends Controller implements HasMiddleware
{
    /**
     * @return list<Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:view,group', only: ['show']),
            new Middleware('can:update,group', only: ['edit', 'update']),
            new Middleware('can:delete,group', only: ['destroy']),
        ];
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $groups = $user->expenseGroups()
            ->with('members')
            ->withCount(['members', 'expenses', 'joinRequests as pending_requests_count' => fn ($query) => $query->where('status', JoinRequest::STATUS_PENDING)])
            ->withSum('expenses', 'amount')
            ->latest('expense_groups.created_at')
            ->get();

        // Where the signed-in person stands in each group, and the overall position per currency.
        $overall = [];

        foreach ($groups as $group) {
            $mine = (new GroupBalances($group))->forMembers()->first(fn (array $row): bool => $row['member']->user_id === $user->id);
            $balance = $mine['balance'] ?? 0.0;

            $group->setAttribute('my_balance', $balance);

            $overall[$group->currency] ??= ['get' => 0.0, 'owe' => 0.0];
            $overall[$group->currency][$balance >= 0 ? 'get' : 'owe'] += abs($balance);
        }

        return view('groups.index', ['groups' => $groups, 'overall' => $overall]);
    }

    public function create(): View
    {
        return view('groups.create');
    }

    public function store(ExpenseGroupRequest $request): RedirectResponse
    {
        $group = DB::transaction(function () use ($request): ExpenseGroup {
            $group = ExpenseGroup::create([
                'name' => $request->validated('name'),
                'description' => $request->validated('description'),
                'currency' => $request->validated('currency') ?: '₹',
            ]);

            $user = $request->user();

            $group->users()->attach($user->id, ['role' => ExpenseGroup::ROLE_OWNER]);
            $group->members()->create(['name' => $user->name, 'user_id' => $user->id]);
            $group->logActivity('group.created', "Group \"{$group->name}\" was created.");

            return $group;
        });

        return redirect()->route('groups.show', $group)->with('status', 'Group created.');
    }

    public function show(Request $request, ExpenseGroup $group): View
    {
        $group->load('members.user');

        $balances = new GroupBalances($group);

        $search = $request->string('q')->trim()->limit(100, '')->toString();
        $category = $request->string('category')->trim()->limit(100, '')->toString();
        $paidBy = $request->integer('paid_by');

        return view('groups.show', [
            'group' => $group,
            'accessUsers' => $group->users()->get(),
            'isOwner' => $group->isOwnedBy($request->user()),
            'joinRequests' => $group->isOwnedBy($request->user())
                ? $group->joinRequests()->where('status', JoinRequest::STATUS_PENDING)->with('user')->oldest()->get()
                : collect(),
            'myMemberId' => $group->members->firstWhere('user_id', $request->user()->id)?->id,
            'inviteUrl' => $group->invite_token ? route('groups.join.show', $group->invite_token) : null,
            'filters' => ['q' => $search, 'category' => $category, 'paid_by' => $paidBy],
            'isFiltered' => $search !== '' || $category !== '' || $paidBy > 0,
            'expenseCount' => $group->expenses()->count(),
            'categoryOptions' => $group->expenses()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'categoryTotals' => $group->expenses()
                ->selectRaw("COALESCE(category, 'Other') as label, SUM(amount) as total, COUNT(*) as expense_count")
                ->groupBy('category')
                ->orderByDesc('total')
                ->get(),
            'expenses' => $group->expenses()
                ->with(['payer.user', 'payers.member', 'creator', 'shares.member'])
                ->withCount('comments')
                ->when($search !== '', fn ($query) => $query->where(
                    fn ($inner) => $inner->where('title', 'like', "%{$search}%")->orWhere('notes', 'like', "%{$search}%")
                ))
                ->when($category !== '', fn ($query) => $query->where('category', $category))
                ->when($paidBy > 0, fn ($query) => $query->where(fn ($inner) => $inner
                    ->where('paid_by_member_id', $paidBy)
                    ->orWhereHas('payers', fn ($payers) => $payers->where('member_id', $paidBy))))
                ->orderByDesc('expense_date')
                ->orderByDesc('id')
                ->get(),
            'settlements' => $group->settlements()
                ->with(['fromMember', 'toMember', 'creator'])
                ->orderByDesc('settled_on')
                ->orderByDesc('id')
                ->get(),
            'monthlyTotals' => $group->expenses()->get(['expense_date', 'amount'])
                ->groupBy(fn ($expense) => $expense->expense_date->format('Y-m'))
                ->map(fn ($month) => (float) $month->sum('amount'))
                ->sortKeys(),
            'rows' => $balances->forDisplay(),
            'suggestions' => $balances->suggestedSettlements(),
            'totalSpent' => $balances->totalSpent(),
        ]);
    }

    public function edit(ExpenseGroup $group): View
    {
        return view('groups.edit', ['group' => $group]);
    }

    public function update(ExpenseGroupRequest $request, ExpenseGroup $group): RedirectResponse
    {
        $group->update([
            'name' => $request->validated('name'),
            'description' => $request->validated('description'),
            'currency' => $request->validated('currency') ?: '₹',
        ]);

        $group->logActivity('group.updated', 'Group details were updated.');

        return redirect()->route('groups.show', $group)->with('status', 'Group updated.');
    }

    public function destroy(ExpenseGroup $group): RedirectResponse
    {
        DB::transaction(function () use ($group): void {
            $group->expenses()->delete();
            $group->settlements()->delete();
            $group->delete();
        });

        return redirect()->route('groups.index')->with('status', 'Group deleted.');
    }
}
