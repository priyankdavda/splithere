<?php

namespace App\Http\Controllers;

use App\Http\Requests\ExpenseRequest;
use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Services\ExpenseSplitter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ExpenseController extends Controller implements HasMiddleware
{
    /**
     * Anyone in the group can add an expense, but only its author (or the group owner) can change it.
     *
     * @return list<Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:update,expense', only: ['edit', 'update']),
            new Middleware('can:delete,expense', only: ['destroy']),
        ];
    }

    public function create(ExpenseGroup $group): View
    {
        return view('expenses.create', [
            'group' => $group,
            'members' => $group->members->whereNotNull('user_id')->values(),
            'defaultPayerId' => $group->members->firstWhere('user_id', request()->user()->id)?->id,
        ]);
    }

    public function store(ExpenseRequest $request, ExpenseGroup $group, ExpenseSplitter $splitter): RedirectResponse
    {
        $expense = DB::transaction(function () use ($request, $group, $splitter): Expense {
            $expense = $group->expenses()->create([
                ...$request->safe()->only($this->expenseFields()),
                'paid_by_member_id' => $request->primaryPayerId(),
                'created_by' => $request->user()->id,
                'receipt_path' => $request->hasFile('receipt') ? $this->storeReceipt($request) : null,
            ]);

            $this->scheduleRepeat($expense);
            $this->replacePayers($expense, $request->payerCents());
            $this->replaceShares($expense, $request->shareCents($splitter), $request->weights());

            return $expense;
        });

        $group->logActivity(
            'expense.created',
            "{$expense->payersLabel()} paid {$group->formatMoney($expense->amount)} for \"{$expense->title}\".",
            $this->snapshot($expense),
        );

        $this->notifyInvolved($group, $expense);

        return redirect()->route('groups.show', $group)->with('status', 'Expense added.');
    }

    /**
     * One expense with its receipt and the comment thread.
     */
    public function show(ExpenseGroup $group, Expense $expense): View
    {
        $expense->load(['payer', 'payers.member', 'creator', 'shares.member', 'comments.user', 'source']);

        return view('expenses.show', [
            'group' => $group,
            'expense' => $expense,
            'isOwner' => $group->isOwnedBy(request()->user()),
        ]);
    }

    public function edit(ExpenseGroup $group, Expense $expense): View
    {
        $expense->load(['shares', 'payers']);

        // People who left the group are not offered, unless this old expense already involves them.
        $involved = $expense->shares->pluck('member_id')
            ->merge($expense->payers->pluck('member_id'))
            ->push($expense->paid_by_member_id);

        return view('expenses.edit', [
            'group' => $group,
            'expense' => $expense,
            'members' => $group->members->filter(fn ($member): bool => $member->user_id !== null || $involved->contains($member->id))->values(),
        ]);
    }

    public function update(ExpenseRequest $request, ExpenseGroup $group, Expense $expense, ExpenseSplitter $splitter): RedirectResponse
    {
        $before = $this->snapshot($expense);
        $oldReceipt = $expense->receipt_path;

        DB::transaction(function () use ($request, $expense, $splitter): void {
            $expense->fill($request->safe()->only($this->expenseFields()));
            $expense->paid_by_member_id = $request->primaryPayerId();

            if ($request->hasFile('receipt')) {
                $expense->receipt_path = $this->storeReceipt($request);
            } elseif ($request->boolean('remove_receipt')) {
                $expense->receipt_path = null;
            }

            $this->scheduleRepeat($expense);
            $this->replacePayers($expense, $request->payerCents());
            $this->replaceShares($expense, $request->shareCents($splitter), $request->weights());
        });

        if ($oldReceipt !== null && $oldReceipt !== $expense->receipt_path) {
            Storage::disk('local')->delete($oldReceipt);
        }

        $expense->refresh();

        $group->logActivity(
            'expense.updated',
            "Expense \"{$expense->title}\" was updated.",
            ['before' => $before, 'after' => $this->snapshot($expense)],
        );

        return redirect()->route('groups.show', $group)->with('status', 'Expense updated.');
    }

    public function destroy(ExpenseGroup $group, Expense $expense): RedirectResponse
    {
        $snapshot = $this->snapshot($expense);

        $expense->delete();

        if ($expense->receipt_path !== null) {
            Storage::disk('local')->delete($expense->receipt_path);
        }

        $group->logActivity(
            'expense.deleted',
            "Expense \"{$snapshot['title']}\" ({$group->formatMoney($snapshot['amount'])}) was deleted.",
            $snapshot,
        );

        return redirect()->route('groups.show', $group)->with('status', 'Expense deleted.');
    }

    /**
     * Tell everyone who paid or shares the expense (except the person adding it) what it means for them.
     */
    private function notifyInvolved(ExpenseGroup $group, Expense $expense): void
    {
        $expense->load(['shares.member.user', 'payers.member.user']);

        $members = $expense->shares->pluck('member')->merge($expense->payers->pluck('member'))->unique('id');

        foreach ($members as $member) {
            if (! $member->user) {
                continue;
            }

            $net = round($expense->paidBy($member->id) - (float) $expense->shares->firstWhere('member_id', $member->id)?->amount, 2);

            $effect = match (true) {
                $net > 0 => 'You get back '.$group->formatMoney($net).'.',
                $net < 0 => 'You owe '.$group->formatMoney(abs($net)).'.',
                default => 'You are even on this one.',
            };

            $group->notifyUsers(
                [$member->user],
                'New expense in '.$group->name,
                auth()->user()->name." added \"{$expense->title}\" ({$group->formatMoney($expense->amount)}). {$effect}",
                route('groups.expenses.show', [$group, $expense], false),
                '🧾',
            );
        }
    }

    /**
     * @return list<string>
     */
    private function expenseFields(): array
    {
        return [
            'title', 'amount', 'expense_date', 'category', 'notes', 'split_type',
            'original_amount', 'original_currency', 'exchange_rate', 'recurrence',
        ];
    }

    private function storeReceipt(ExpenseRequest $request): string
    {
        return $request->file('receipt')->store('receipts', 'local');
    }

    /**
     * Keep `next_run_on` in step with the chosen repeat: cleared when the repeat is off,
     * otherwise the first date in the cycle that is still to come (past dates are not back-filled).
     */
    private function scheduleRepeat(Expense $expense): void
    {
        if (! $expense->isRecurring()) {
            $expense->next_run_on = null;
            $expense->save();

            return;
        }

        if ($expense->isDirty('recurrence') || $expense->wasRecentlyCreated || $expense->next_run_on === null) {
            $next = $expense->nextOccurrenceAfter($expense->expense_date);

            while ($next->lt(today())) {
                $next = $expense->nextOccurrenceAfter($next);
            }

            $expense->next_run_on = $next;
        }

        $expense->save();
    }

    /**
     * @param  array<int, int>  $payerCents  Member id => what that person paid, in cents.
     */
    private function replacePayers(Expense $expense, array $payerCents): void
    {
        $expense->payers()->delete();

        foreach ($payerCents as $memberId => $cents) {
            $expense->payers()->create(['member_id' => $memberId, 'amount' => ExpenseSplitter::fromCents($cents)]);
        }
    }

    /**
     * @param  array<int, int>  $shareCents  Member id => share in cents.
     * @param  array<int, string>  $weights  Member id => percentage or share count entered, if any.
     */
    private function replaceShares(Expense $expense, array $shareCents, array $weights = []): void
    {
        $expense->shares()->delete();

        foreach ($shareCents as $memberId => $cents) {
            $expense->shares()->create([
                'member_id' => $memberId,
                'amount' => ExpenseSplitter::fromCents($cents),
                'weight' => $weights[$memberId] ?? null,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Expense $expense): array
    {
        $expense->loadMissing(['payer', 'payers.member', 'shares.member']);

        return [
            'title' => $expense->title,
            'amount' => (string) $expense->amount,
            'paid_by' => $expense->payersLabel(),
            'date' => $expense->expense_date->toDateString(),
            'split_type' => $expense->split_type,
            'shares' => $expense->shares->mapWithKeys(
                fn ($share): array => [$share->member->name => (string) $share->amount]
            )->all(),
        ];
    }
}
