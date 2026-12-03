<?php

namespace App\Console\Commands;

use App\Models\Expense;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PostRecurringExpenses extends Command
{
    protected $signature = 'expenses:post-recurring';

    protected $description = 'Post a copy of every repeating expense whose next date has arrived';

    /**
     * Most copies posted for one expense in a single run, in case the scheduler was off for a long time.
     */
    private const MAX_CATCH_UP = 12;

    public function handle(): int
    {
        $posted = 0;

        Expense::query()
            ->whereNotNull('recurrence')
            ->whereDate('next_run_on', '<=', today())
            ->orderBy('id')
            ->each(function (Expense $template) use (&$posted): void {
                for ($i = 0; $i < self::MAX_CATCH_UP && $template->next_run_on->lte(today()); $i++) {
                    DB::transaction(fn () => $this->post($template));
                    $posted++;
                }

                if ($template->next_run_on->lte(today())) {
                    $template->update(['next_run_on' => $template->nextOccurrenceAfter(today())]);
                }
            });

        $this->info("Posted {$posted} repeating expense(s).");

        return self::SUCCESS;
    }

    /**
     * Copy the template for its due date and move the template on to the next date.
     */
    private function post(Expense $template): void
    {
        $template->loadMissing(['shares', 'payers', 'payer', 'expenseGroup']);

        $copy = $template->expenseGroup->expenses()->create([
            'paid_by_member_id' => $template->paid_by_member_id,
            'title' => $template->title,
            'amount' => $template->amount,
            'expense_date' => $template->next_run_on,
            'category' => $template->category,
            'notes' => $template->notes,
            'split_type' => $template->split_type,
            'original_amount' => $template->original_amount,
            'original_currency' => $template->original_currency,
            'exchange_rate' => $template->exchange_rate,
            'created_by' => $template->created_by,
            'recurring_source_id' => $template->id,
        ]);

        foreach ($template->payers as $payer) {
            $copy->payers()->create($payer->only(['member_id', 'amount']));
        }

        foreach ($template->shares as $share) {
            $copy->shares()->create($share->only(['member_id', 'amount', 'weight']));
        }

        $template->expenseGroup->logActivity(
            'expense.repeated',
            "Repeating expense \"{$copy->title}\" ({$template->expenseGroup->formatMoney($copy->amount)}) was added for {$copy->expense_date->format('d M Y')}.",
            ['source_expense_id' => $template->id],
        );

        $template->update(['next_run_on' => $template->nextOccurrenceAfter($template->next_run_on)]);
    }
}
