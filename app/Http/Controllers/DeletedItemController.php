<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Models\Settlement;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * The owner's view of what was deleted from a group, with a way to bring entries back.
 * The routes sit behind the `manageAccess` check, so only the owner gets here.
 */
class DeletedItemController extends Controller
{
    public function index(ExpenseGroup $group): View
    {
        return view('groups.deleted', [
            'group' => $group,
            'expenses' => $group->expenses()->onlyTrashed()->with(['payer', 'creator'])->latest('deleted_at')->get(),
            'settlements' => $group->settlements()->onlyTrashed()->with(['fromMember', 'toMember', 'creator'])->latest('deleted_at')->get(),
        ]);
    }

    public function restoreExpense(ExpenseGroup $group, Expense $expense): RedirectResponse
    {
        $expense->restore();

        // A repeating expense that was switched off for a while must not post a backlog of old copies.
        if ($expense->isRecurring() && $expense->next_run_on?->lt(today())) {
            $next = $expense->nextOccurrenceAfter($expense->next_run_on);

            while ($next->lt(today())) {
                $next = $expense->nextOccurrenceAfter($next);
            }

            $expense->update(['next_run_on' => $next]);
        }

        $group->logActivity('expense.restored', "Expense \"{$expense->title}\" ({$group->formatMoney($expense->amount)}) was restored.");

        return redirect()->route('groups.deleted.index', $group)->with('status', 'Expense restored.');
    }

    public function restoreSettlement(ExpenseGroup $group, Settlement $settlement): RedirectResponse
    {
        $settlement->restore();
        $settlement->load(['fromMember', 'toMember']);

        $group->logActivity(
            'settlement.restored',
            "Payment of {$group->formatMoney($settlement->amount)} from {$settlement->fromMember->name} to {$settlement->toMember->name} was restored.",
        );

        return redirect()->route('groups.deleted.index', $group)->with('status', 'Payment restored.');
    }
}
