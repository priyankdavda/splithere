<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\User;
use App\Services\GroupBalances;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiplePayersTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ExpenseGroup $group;

    private Member $a;

    private Member $b;

    private Member $c;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-03 10:00:00');

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
        $this->group = ExpenseGroup::factory()->ownedBy($this->user)->create();
        $this->a = Member::factory()->for($this->group)->create(['name' => 'Asha']);
        $this->b = Member::factory()->for($this->group)->create(['name' => 'Bala']);
        $this->c = Member::factory()->for($this->group)->create(['name' => 'Charu']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $extra = []): array
    {
        return array_merge([
            'title' => 'Hotel',
            'amount' => '900',
            'multiple_payers' => '1',
            'payers' => [$this->a->id => '600', $this->b->id => '300', $this->c->id => ''],
            'expense_date' => '2026-12-01',
            'split_type' => 'equal',
            'participants' => [$this->a->id, $this->b->id, $this->c->id],
        ], $extra);
    }

    /**
     * @return array<string, float>
     */
    private function balances(): array
    {
        return (new GroupBalances($this->group->fresh()->load('members')))
            ->forMembers()
            ->mapWithKeys(fn (array $row) => [$row['member']->name => $row['balance']])
            ->all();
    }

    public function test_several_people_can_pay_for_one_expense(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload())->assertSessionHasNoErrors();

        $expense = Expense::with('payers')->firstOrFail();
        $this->assertSame(2, $expense->payers->count());
        $this->assertSame($this->a->id, $expense->paid_by_member_id);
        $this->assertSame('Asha and Bala', $expense->payersLabel());

        // Each owes 300. Asha paid 600 (+300), Bala paid 300 (0), Charu paid nothing (-300).
        $this->assertSame(['Asha' => 300.0, 'Bala' => 0.0, 'Charu' => -300.0], $this->balances());
        $this->assertSame(0.0, round(array_sum($this->balances()), 2));
        $this->assertDatabaseHas('activity_logs', ['action' => 'expense.created', 'description' => 'Asha and Bala paid ₹ 900.00 for "Hotel".']);
    }

    public function test_a_single_payer_still_works_and_is_stored_as_one_payer_row(): void
    {
        $this->post(route('groups.expenses.store', $this->group), [
            'title' => 'Taxi',
            'amount' => '300',
            'paid_by_member_id' => $this->a->id,
            'expense_date' => '2026-12-01',
            'split_type' => 'equal',
            'participants' => [$this->a->id, $this->b->id, $this->c->id],
        ])->assertSessionHasNoErrors();

        $expense = Expense::with('payers')->firstOrFail();
        $this->assertSame([$this->a->id => '300.00'], $expense->payers->pluck('amount', 'member_id')->all());
        $this->assertSame(['Asha' => 200.0, 'Bala' => -100.0, 'Charu' => -100.0], $this->balances());
    }

    public function test_the_payers_must_add_up_to_the_total(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['payers' => [$this->a->id => '500', $this->b->id => '300']]))
            ->assertSessionHasErrors('payers');
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['payers' => [$this->a->id => '0']]))
            ->assertSessionHasErrors('payers');
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['payers' => [$this->a->id => '-5', $this->b->id => '905']]))
            ->assertSessionHasErrors('payers.*');

        $stranger = Member::factory()->for(ExpenseGroup::factory())->create();
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['payers' => [$stranger->id => '900']]))
            ->assertSessionHasErrors('payers');

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_a_single_payer_is_required_when_several_are_not_chosen(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['multiple_payers' => null, 'payers' => null]))
            ->assertSessionHasErrors('paid_by_member_id');
    }

    public function test_pennies_in_the_payments_are_exact(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'amount' => '100.10',
            'payers' => [$this->a->id => '33.37', $this->b->id => '66.73'],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(0.0, round(array_sum($this->balances()), 2));
    }

    public function test_editing_can_switch_between_one_and_several_payers(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload());
        $expense = Expense::firstOrFail();

        $this->get(route('groups.expenses.edit', [$this->group, $expense]))
            ->assertOk()->assertSee('name="multiple_payers"', false)->assertSee('value="600.00"', false);

        $this->put(route('groups.expenses.update', [$this->group, $expense]), $this->payload([
            'multiple_payers' => null, 'payers' => null, 'paid_by_member_id' => $this->c->id,
        ]))->assertSessionHasNoErrors();

        $this->assertSame([$this->c->id => '900.00'], $expense->payers()->pluck('amount', 'member_id')->all());
        $this->assertSame($this->c->id, $expense->fresh()->paid_by_member_id);
        $this->assertSame(['Asha' => -300.0, 'Bala' => -300.0, 'Charu' => 600.0], $this->balances());

        $this->put(route('groups.expenses.update', [$this->group, $expense]), $this->payload(['payers' => [$this->b->id => '400', $this->c->id => '500']]));
        $this->assertSame(2, $expense->payers()->count());
        $this->assertSame($this->c->id, $expense->fresh()->paid_by_member_id);
    }

    public function test_the_list_shows_every_payer_and_each_persons_net(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload());
        $this->get(route('groups.show', $this->group))->assertSee('Asha')->assertSee('Bala')->assertSee('₹ 600.00')->assertSee('₹ 300.00');

        $asha = User::factory()->create();
        $this->a->update(['user_id' => $asha->id]);
        $this->group->users()->attach($asha->id, ['role' => 'member']);
        $this->actingAs($asha)->get(route('groups.show', $this->group))->assertSee('you get ₹ 300.00');
    }

    public function test_filter_by_payer_includes_expenses_where_they_paid_part(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['title' => 'Shared hotel']));
        $this->post(route('groups.expenses.store', $this->group), [
            'title' => 'Chai', 'amount' => '30', 'paid_by_member_id' => $this->c->id,
            'expense_date' => '2026-12-01', 'split_type' => 'equal', 'participants' => [$this->c->id],
        ]);

        $this->get(route('groups.show', [$this->group, 'paid_by' => $this->b->id]))
            ->assertSee('Shared hotel')->assertDontSee('Chai');
    }

    public function test_exports_summary_and_repeats_include_all_payers(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload(['recurrence' => 'weekly', 'expense_date' => '2026-12-03']));

        $csv = $this->get(route('groups.export', $this->group))->streamedContent();
        $this->assertStringContainsString('Asha and Bala', $csv);
        $this->get(route('groups.summary', $this->group))->assertSee('Asha and Bala');

        $this->travelTo('2026-12-10 00:10:00');
        $this->artisan('expenses:post-recurring')->assertSuccessful();

        $copy = Expense::whereNotNull('recurring_source_id')->firstOrFail();
        $this->assertSame(2, $copy->payers()->count());
        $this->assertSame(['Asha' => 600.0, 'Bala' => 0.0, 'Charu' => -600.0], $this->balances());
    }

    public function test_a_deleted_expense_no_longer_counts_but_its_payer_rows_are_kept(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload());
        $expense = Expense::firstOrFail();

        $this->delete(route('groups.expenses.destroy', [$this->group, $expense]));

        $this->assertSoftDeleted($expense);
        $this->assertDatabaseCount('expense_payers', 2);
        $this->assertSame(['Asha' => 0.0, 'Bala' => 0.0, 'Charu' => 0.0], $this->balances());
    }

    public function test_a_member_who_paid_part_of_an_expense_has_transactions(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload());

        $this->assertTrue($this->b->hasTransactions());
    }
}
