<?php

namespace App\Http\Controllers;

use App\Models\ExpenseGroup;
use App\Services\GroupBalances;
use Illuminate\Contracts\View\View;

class GroupSummaryController extends Controller
{
    /**
     * A print-friendly page (use the browser's "Save as PDF") with the totals, who pays whom and every expense.
     */
    public function __invoke(ExpenseGroup $group): View
    {
        $group->load('members');

        $balances = new GroupBalances($group);

        return view('groups.summary', [
            'group' => $group,
            'rows' => $balances->forDisplay(),
            'suggestions' => $balances->suggestedSettlements(),
            'totalSpent' => $balances->totalSpent(),
            'categoryTotals' => $group->expenses()
                ->selectRaw("COALESCE(category, 'Other') as label, SUM(amount) as total, COUNT(*) as expense_count")
                ->groupBy('category')
                ->orderByDesc('total')
                ->get(),
            'expenses' => $group->expenses()
                ->with(['payer', 'payers.member', 'shares.member'])
                ->orderBy('expense_date')
                ->orderBy('id')
                ->get(),
            'settlements' => $group->settlements()
                ->with(['fromMember', 'toMember'])
                ->orderBy('settled_on')
                ->orderBy('id')
                ->get(),
        ]);
    }
}
