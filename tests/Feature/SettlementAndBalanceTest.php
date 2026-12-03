<?php

namespace Tests\Feature;

use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\User;
use App\Services\GroupBalances;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettlementAndBalanceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ExpenseGroup $group;

    /** @var array<string, Member> */
    private array $members = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $this->group = ExpenseGroup::factory()->ownedBy($this->user)->create();

        foreach (['A', 'B', 'C'] as $name) {
            $this->members[$name] = Member::factory()->for($this->group)->create(['name' => $name]);
        }
    }

    private function addExpense(string $payer, string $amount, ?array $between = null): void
    {
        $between ??= array_keys($this->members);

        $this->post(route('groups.expenses.store', $this->group), [
            'title' => 'Expense',
            'amount' => $amount,
            'paid_by_member_id' => $this->members[$payer]->id,
            'expense_date' => '2026-12-01',
            'split_type' => 'equal',
            'participants' => array_map(fn (string $name) => $this->members[$name]->id, $between),
        ])->assertSessionHasNoErrors();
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

    public function test_balances_show_who_gets_back_and_who_owes(): void
    {
        $this->addExpense('A', '300');

        $this->assertSame(['A' => 200.0, 'B' => -100.0, 'C' => -100.0], $this->balances());
    }

    public function test_balances_add_up_to_zero_across_several_expenses(): void
    {
        $this->addExpense('A', '100.10');
        $this->addExpense('B', '57.35', ['B', 'C']);
        $this->addExpense('C', '10.01', ['A', 'C']);

        $this->assertEqualsWithDelta(0.0, array_sum($this->balances()), 0.001);
    }

    public function test_total_spent_sums_all_expenses(): void
    {
        $this->addExpense('A', '300');
        $this->addExpense('B', '50.50');

        $this->assertSame(350.50, (new GroupBalances($this->group))->totalSpent());
    }

    public function test_suggested_settlements_clear_every_balance(): void
    {
        $this->addExpense('A', '300');

        $suggestions = (new GroupBalances($this->group->load('members')))->suggestedSettlements();

        $this->assertCount(2, $suggestions);
        foreach ($suggestions as $suggestion) {
            $this->assertSame('A', $suggestion['to']->name);
            $this->assertSame(100.0, $suggestion['amount']);
        }
    }

    public function test_suggestions_use_the_fewest_payments_for_a_chain_of_debts(): void
    {
        $this->addExpense('A', '60', ['A', 'B']);
        $this->addExpense('B', '60', ['B', 'C']);

        $suggestions = (new GroupBalances($this->group->load('members')))->suggestedSettlements();

        $this->assertCount(1, $suggestions);
        $this->assertSame('C', $suggestions[0]['from']->name);
        $this->assertSame('A', $suggestions[0]['to']->name);
        $this->assertSame(30.0, $suggestions[0]['amount']);
    }

    public function test_recording_a_payment_updates_balances_and_is_logged(): void
    {
        $this->addExpense('A', '300');

        $this->post(route('groups.settlements.store', $this->group), [
            'from_member_id' => $this->members['B']->id,
            'to_member_id' => $this->members['A']->id,
            'amount' => '100',
            'settled_on' => '2026-12-02',
            'note' => 'UPI',
        ])->assertRedirect(route('groups.show', $this->group));

        $this->assertSame(['A' => 100.0, 'B' => 0.0, 'C' => -100.0], $this->balances());

        $log = $this->group->activityLogs()->where('action', 'settlement.created')->firstOrFail();
        $this->assertStringContainsString('B paid', $log->description);
        $this->assertSame('UPI', $log->properties['note']);
    }

    public function test_everyone_is_settled_after_all_suggested_payments(): void
    {
        $this->addExpense('A', '300');

        foreach ((new GroupBalances($this->group->load('members')))->suggestedSettlements() as $suggestion) {
            $this->post(route('groups.settlements.store', $this->group), [
                'from_member_id' => $suggestion['from']->id,
                'to_member_id' => $suggestion['to']->id,
                'amount' => $suggestion['amount'],
                'settled_on' => '2026-12-02',
            ]);
        }

        $this->assertSame(['A' => 0.0, 'B' => 0.0, 'C' => 0.0], $this->balances());
        $this->assertSame([], (new GroupBalances($this->group->fresh()->load('members')))->suggestedSettlements());
    }

    public function test_payment_validation(): void
    {
        $stranger = Member::factory()->for(ExpenseGroup::factory())->create();

        $this->post(route('groups.settlements.store', $this->group), [
            'from_member_id' => $this->members['A']->id,
            'to_member_id' => $this->members['A']->id,
            'amount' => '10',
            'settled_on' => '2026-12-02',
        ])->assertSessionHasErrors('to_member_id');

        $this->post(route('groups.settlements.store', $this->group), [
            'from_member_id' => $this->members['A']->id,
            'to_member_id' => $stranger->id,
            'amount' => '10',
            'settled_on' => '2026-12-02',
        ])->assertSessionHasErrors('to_member_id');

        $this->post(route('groups.settlements.store', $this->group), [
            'from_member_id' => $this->members['A']->id,
            'to_member_id' => $this->members['B']->id,
            'amount' => '-5',
            'settled_on' => '2026-12-02',
        ])->assertSessionHasErrors('amount');

        $this->assertDatabaseCount('settlements', 0);
    }

    public function test_deleting_a_payment_restores_the_balance_and_is_logged(): void
    {
        $this->addExpense('A', '300');
        $settlement = Settlement::factory()->create([
            'expense_group_id' => $this->group->id,
            'from_member_id' => $this->members['B']->id,
            'to_member_id' => $this->members['A']->id,
            'amount' => '100.00',
        ]);

        $this->delete(route('groups.settlements.destroy', [$this->group, $settlement]))
            ->assertRedirect(route('groups.show', $this->group));

        $this->assertModelMissing($settlement);
        $this->assertSame(['A' => 200.0, 'B' => -100.0, 'C' => -100.0], $this->balances());
        $this->assertDatabaseHas('activity_logs', ['expense_group_id' => $this->group->id, 'action' => 'settlement.deleted']);
    }

    public function test_payment_form_is_prefilled_from_a_suggestion(): void
    {
        $this->get(route('groups.settlements.create', [$this->group, 'from' => $this->members['B']->id, 'to' => $this->members['A']->id, 'amount' => '100.00']))
            ->assertOk()
            ->assertSee('value="100.00"', false);
    }

    public function test_group_page_shows_balances_and_suggestions(): void
    {
        $this->addExpense('A', '300');

        $this->get(route('groups.show', $this->group))
            ->assertOk()
            ->assertSee('gets back')
            ->assertSee('owes')
            ->assertSee('₹ 300.00')
            ->assertSee('Who pays whom');
    }

    public function test_activity_log_lists_entries_newest_first(): void
    {
        $this->group->logActivity('test.first', 'First thing');
        $this->group->logActivity('test.second', 'Second thing');

        $this->get(route('groups.activity.index', $this->group))
            ->assertOk()
            ->assertSeeInOrder(['Second thing', 'First thing']);
    }
}
