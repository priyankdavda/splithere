<?php

namespace App\Http\Controllers;

use App\Models\ExpenseGroup;
use App\Services\GroupBalances;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GroupExportController extends Controller
{
    public function __invoke(Request $request, ExpenseGroup $group): StreamedResponse
    {
        $type = $request->query('type') === 'balances' ? 'balances' : 'expenses';
        $filename = Str::slug($group->name) ?: 'group';

        return response()->streamDownload(function () use ($group, $type): void {
            $out = fopen('php://output', 'w');

            // Byte order mark so Excel opens the file as UTF-8 (currency symbols, non-English names).
            fwrite($out, "\xEF\xBB\xBF");

            if ($type === 'balances') {
                $this->writeBalances($out, $group);
            } else {
                $this->writeExpenses($out, $group);
            }

            fclose($out);
        }, "{$filename}-{$type}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  resource  $out
     */
    private function writeExpenses($out, ExpenseGroup $group): void
    {
        $members = $group->members;

        fputcsv($out, array_merge(
            ['Date', 'Title', 'Category', 'Notes', 'Paid by', 'Amount', 'Split type'],
            $members->map(fn ($member) => $this->safe($member->name))->all(),
        ));

        $group->expenses()
            ->with(['payer', 'payers.member', 'shares'])
            ->orderBy('expense_date')
            ->orderBy('id')
            ->each(function ($expense) use ($out, $members): void {
                $shares = $expense->shares->pluck('amount', 'member_id');

                fputcsv($out, array_merge([
                    $expense->expense_date->toDateString(),
                    $this->safe($expense->title),
                    $this->safe($expense->category),
                    $this->safe($expense->notes),
                    $this->safe($expense->payersLabel()),
                    (string) $expense->amount,
                    $expense->split_type,
                ], $members->map(fn ($member) => (string) ($shares[$member->id] ?? '0.00'))->all()));
            });
    }

    /**
     * @param  resource  $out
     */
    private function writeBalances($out, ExpenseGroup $group): void
    {
        fputcsv($out, ['Member', 'Paid', 'Own share', 'Payments sent', 'Payments received', 'Balance (+ gets back, - owes)']);

        foreach ((new GroupBalances($group->load('members')))->forMembers() as $row) {
            fputcsv($out, [
                $this->safe($row['member']->name),
                number_format($row['paid'], 2, '.', ''),
                number_format($row['owed'], 2, '.', ''),
                number_format($row['sent'], 2, '.', ''),
                number_format($row['received'], 2, '.', ''),
                number_format($row['balance'], 2, '.', ''),
            ]);
        }
    }

    /**
     * Neutralise spreadsheet formulas in user-entered text (CSV injection).
     */
    private function safe(?string $value): string
    {
        $value ??= '';

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}
