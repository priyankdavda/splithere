<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CurrencyAndRecurringTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ExpenseGroup $group;

    private Member $a;

    private Member $b;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-03 10:00:00');

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
        $this->group = ExpenseGroup::factory()->ownedBy($this->user)->create();
        $this->a = Member::factory()->for($this->group)->create(['name' => 'A']);
        $this->b = Member::factory()->for($this->group)->create(['name' => 'B']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $extra = []): array
    {
        return array_merge([
            'title' => 'Rent',
            'amount' => '1000',
            'paid_by_member_id' => $this->a->id,
            'expense_date' => '2026-11-01',
            'split_type' => 'equal',
            'participants' => [$this->a->id, $this->b->id],
        ], $extra);
    }

    public function test_a_foreign_currency_expense_is_converted_into_the_group_currency(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'amount' => '',
            'original_currency' => 'USD',
            'original_amount' => '20',
            'exchange_rate' => '83.5',
        ]))->assertSessionHasNoErrors();

        $expense = Expense::firstOrFail();
        $this->assertSame('1670.00', $expense->amount);
        $this->assertSame('USD', $expense->original_currency);
        $this->assertSame('20.00', $expense->original_amount);
        $this->assertEqualsWithDelta(83.5, (float) $expense->exchange_rate, 0.0001);
        $this->assertSame(['835.00', '835.00'], $expense->shares()->orderBy('id')->pluck('amount')->all());

        $this->get(route('groups.show', $this->group))->assertSee('USD 20.00 @ 83.5');
        $this->get(route('groups.expenses.show', [$this->group, $expense]))->assertSee('Paid as USD 20.00');
    }

    public function test_the_conversion_is_rounded_to_paise(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'amount' => '',
            'original_currency' => 'EUR',
            'original_amount' => '33.33',
            'exchange_rate' => '90.123456',
            'participants' => [$this->a->id],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(number_format(round(33.33 * 90.123456, 2), 2, '.', ''), Expense::firstOrFail()->amount);
    }

    public function test_half_filled_currency_fields_are_rejected(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['original_currency' => 'USD']))
            ->assertSessionHasErrors(['original_amount', 'exchange_rate']);

        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'original_currency' => 'US D<',
            'original_amount' => '5',
            'exchange_rate' => '80',
        ]))->assertSessionHasErrors('original_currency');

        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'original_currency' => 'USD',
            'original_amount' => '5',
            'exchange_rate' => '0',
        ]))->assertSessionHasErrors('exchange_rate');

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_clearing_the_currency_fields_turns_the_conversion_off(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'amount' => '', 'original_currency' => 'USD', 'original_amount' => '20', 'exchange_rate' => '83.5',
        ]));
        $expense = Expense::firstOrFail();

        $this->put(route('groups.expenses.update', [$this->group, $expense]), $this->payload([
            'amount' => '500', 'original_currency' => '', 'original_amount' => '', 'exchange_rate' => '',
        ]))->assertSessionHasNoErrors();

        $expense->refresh();
        $this->assertSame('500.00', $expense->amount);
        $this->assertFalse($expense->isForeignCurrency());
    }

    public function test_a_repeating_expense_is_scheduled_for_the_next_future_date_without_back_filling(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['recurrence' => 'monthly']))->assertSessionHasNoErrors();

        $expense = Expense::firstOrFail();
        $this->assertSame('monthly', $expense->recurrence);
        $this->assertSame('2027-01-01', $expense->next_run_on->toDateString());
        $this->assertSame(1, Expense::count());

        $this->put(route('groups.expenses.update', [$this->group, $expense]), $this->payload(['recurrence' => '']));
        $this->assertNull($expense->fresh()->next_run_on);
        $this->assertNull($expense->fresh()->recurrence);
    }

    public function test_the_command_posts_due_copies_with_the_same_split_and_moves_the_date_on(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['recurrence' => 'monthly']));
        $template = Expense::firstOrFail();

        $this->artisan('expenses:post-recurring')->expectsOutput('Posted 0 repeating expense(s).')->assertSuccessful();
        $this->assertSame(1, Expense::count());

        $this->travelTo('2027-01-01 00:10:00');
        $this->artisan('expenses:post-recurring')->expectsOutput('Posted 1 repeating expense(s).')->assertSuccessful();

        $copy = Expense::where('recurring_source_id', $template->id)->firstOrFail();
        $this->assertSame('2027-01-01', $copy->expense_date->toDateString());
        $this->assertSame('1000.00', $copy->amount);
        $this->assertNull($copy->recurrence);
        $this->assertSame($this->user->id, $copy->created_by);
        $this->assertSame(['500.00', '500.00'], $copy->shares()->orderBy('id')->pluck('amount')->all());
        $this->assertSame('2027-02-01', $template->fresh()->next_run_on->toDateString());
        $this->assertDatabaseHas('activity_logs', ['expense_group_id' => $this->group->id, 'action' => 'expense.repeated']);

        $this->artisan('expenses:post-recurring')->expectsOutput('Posted 0 repeating expense(s).');
        $this->assertSame(2, Expense::count());
    }

    public function test_the_command_catches_up_after_missed_days(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['recurrence' => 'weekly', 'expense_date' => '2026-12-03']));
        $template = Expense::firstOrFail();
        $this->assertSame('2026-12-10', $template->next_run_on->toDateString());

        $this->travelTo('2026-12-25 00:10:00');
        $this->artisan('expenses:post-recurring')->expectsOutput('Posted 3 repeating expense(s).');

        $this->assertSame(
            ['2026-12-10', '2026-12-17', '2026-12-24'],
            Expense::where('recurring_source_id', $template->id)->orderBy('expense_date')->get()->map(fn ($e) => $e->expense_date->toDateString())->all(),
        );
        $this->assertSame('2026-12-31', $template->fresh()->next_run_on->toDateString());
    }

    public function test_deleting_the_template_stops_the_repeat_but_keeps_earlier_copies(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['recurrence' => 'monthly']));
        $template = Expense::firstOrFail();
        $this->travelTo('2027-01-01 00:10:00');
        $this->artisan('expenses:post-recurring');

        $this->delete(route('groups.expenses.destroy', [$this->group, $template]));

        $this->assertSoftDeleted($template);
        $copy = Expense::firstOrFail();
        $this->assertSame($template->id, $copy->recurring_source_id);
        $this->artisan('expenses:post-recurring')->expectsOutput('Posted 0 repeating expense(s).');
    }
}
