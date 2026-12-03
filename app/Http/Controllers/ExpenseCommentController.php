<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseComment;
use App\Models\ExpenseGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ExpenseCommentController extends Controller implements HasMiddleware
{
    /**
     * @return list<Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware('can:delete,comment', only: ['destroy']),
        ];
    }

    public function store(Request $request, ExpenseGroup $group, Expense $expense): RedirectResponse
    {
        $body = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ])['body'];

        $expense->comments()->create(['user_id' => $request->user()->id, 'body' => $body]);

        return redirect()->route('groups.expenses.show', [$group, $expense])->with('status', 'Comment added.');
    }

    public function destroy(ExpenseGroup $group, Expense $expense, ExpenseComment $comment): RedirectResponse
    {
        $comment->delete();

        return redirect()->route('groups.expenses.show', [$group, $expense])->with('status', 'Comment deleted.');
    }
}
