<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExpenseTest extends TestCase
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

        foreach (['Priyank', 'Rahul', 'Amit'] as $name) {
            $this->members[$name] = Member::factory()->for($this->group)->create(['name' => $name]);
        }
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Hotel',
            'amount' => '100.00',
            'paid_by_member_id' => $this->members['Priyank']->id,
            'expense_date' => '2026-12-01',
            'split_type' => 'equal',
            'participants' => collect($this->members)->pluck('id')->all(),
        ], $overrides);
    }

    public function test_expense_is_split_equally_and_cents_are_not_lost(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload())
            ->assertRedirect(route('groups.show', $this->group));

        $expense = Expense::firstOrFail();

        $this->assertSame('100.00', (string) $expense->amount);
        $this->assertSame(['33.33', '33.33', '33.34'], $expense->shares->pluck('amount')->map(fn ($a) => (string) $a)->sort()->values()->all());
        $this->assertEqualsWithDelta(100.00, (float) $expense->shares->sum('amount'), 0.001);
    }

    public function test_expense_can_be_split_between_a_subset_of_members(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'amount' => '90',
            'participants' => [$this->members['Priyank']->id, $this->members['Rahul']->id],
        ]))->assertSessionHasNoErrors();

        $shares = Expense::firstOrFail()->shares;

        $this->assertCount(2, $shares);
        $this->assertSame(['45.00', '45.00'], $shares->pluck('amount')->map(fn ($a) => (string) $a)->all());
    }

    public function test_exact_split_is_stored_per_member(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'amount' => '100',
            'split_type' => 'exact',
            'participants' => [$this->members['Priyank']->id, $this->members['Rahul']->id],
            'shares' => [$this->members['Priyank']->id => '70', $this->members['Rahul']->id => '30'],
        ]))->assertSessionHasNoErrors();

        $shares = Expense::firstOrFail()->shares->pluck('amount', 'member_id')->map(fn ($a) => (string) $a);

        $this->assertSame('70.00', $shares[$this->members['Priyank']->id]);
        $this->assertSame('30.00', $shares[$this->members['Rahul']->id]);
    }

    public function test_exact_split_must_add_up_to_the_total(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'amount' => '100',
            'split_type' => 'exact',
            'participants' => [$this->members['Priyank']->id, $this->members['Rahul']->id],
            'shares' => [$this->members['Priyank']->id => '70', $this->members['Rahul']->id => '20'],
        ]))->assertSessionHasErrors('shares');

        $this->assertDatabaseCount('expenses', 0);
    }

    /**
     * @return array<string, array{0: string, 1: mixed}>
     */
    public static function invalidFields(): array
    {
        return [
            'missing title' => ['title', ''],
            'zero amount' => ['amount', '0'],
            'non numeric amount' => ['amount', 'abc'],
            'too many decimals' => ['amount', '10.123'],
            'bad date' => ['expense_date', 'not-a-date'],
            'unknown split type' => ['split_type', 'by-height'],
            'nobody to split with' => ['participants', []],
        ];
    }

    #[DataProvider('invalidFields')]
    public function test_invalid_expense_is_rejected(string $field, mixed $value): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([$field => $value]))
            ->assertSessionHasErrors($field);

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_payer_and_participants_must_belong_to_the_group(): void
    {
        $stranger = Member::factory()->for(ExpenseGroup::factory())->create();

        $this->post(route('groups.expenses.store', $this->group), $this->payload(['paid_by_member_id' => $stranger->id]))
            ->assertSessionHasErrors('paid_by_member_id');

        $this->post(route('groups.expenses.store', $this->group), $this->payload(['participants' => [$stranger->id]]))
            ->assertSessionHasErrors('participants.0');

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_creating_an_expense_is_logged_with_a_snapshot(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload());

        $log = $this->group->activityLogs()->where('action', 'expense.created')->firstOrFail();

        $this->assertStringContainsString('Priyank paid', $log->description);
        $this->assertSame('Hotel', $log->properties['title']);
        $this->assertSame('Priyank', $log->properties['paid_by']);
        $this->assertCount(3, $log->properties['shares']);
    }

    public function test_updating_an_expense_replaces_its_shares_and_logs_before_and_after(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload());
        $expense = Expense::firstOrFail();

        $this->put(route('groups.expenses.update', [$this->group, $expense]), $this->payload([
            'title' => 'Hotel (fixed)',
            'amount' => '60',
            'participants' => [$this->members['Rahul']->id, $this->members['Amit']->id],
        ]))->assertRedirect(route('groups.show', $this->group));

        $expense->refresh();

        $this->assertSame('Hotel (fixed)', $expense->title);
        $this->assertSame(['30.00', '30.00'], $expense->shares->pluck('amount')->map(fn ($a) => (string) $a)->all());

        $log = $this->group->activityLogs()->where('action', 'expense.updated')->firstOrFail();
        $this->assertSame('Hotel', $log->properties['before']['title']);
        $this->assertSame('Hotel (fixed)', $log->properties['after']['title']);
    }

    public function test_deleting_an_expense_hides_it_keeps_the_record_and_logs_it(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload());
        $expense = Expense::firstOrFail();

        $this->delete(route('groups.expenses.destroy', [$this->group, $expense]))
            ->assertRedirect(route('groups.show', $this->group));

        $this->assertSoftDeleted($expense);
        $this->assertSame(0, Expense::count());
        $this->assertTrue($expense->shares()->exists());
        $this->assertSame('Hotel', $this->group->activityLogs()->where('action', 'expense.deleted')->firstOrFail()->properties['title']);
    }

    public function test_expense_cannot_be_changed_through_another_group(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload());
        $expense = Expense::firstOrFail();
        $other = ExpenseGroup::factory()->ownedBy($this->user)->create();

        $this->delete(route('groups.expenses.destroy', [$other, $expense]))->assertNotFound();
        $this->get(route('groups.expenses.edit', [$other, $expense]))->assertNotFound();

        $this->assertModelExists($expense);
    }

    public function test_create_and_edit_forms_render(): void
    {
        $this->members['Priyank']->update(['user_id' => $this->user->id]);

        $this->get(route('groups.expenses.create', $this->group))->assertOk()->assertSee('Priyank');

        $this->post(route('groups.expenses.store', $this->group), $this->payload());

        $this->get(route('groups.expenses.edit', [$this->group, Expense::firstOrFail()]))
            ->assertOk()
            ->assertSee('Hotel');
    }

    public function test_percentage_split_is_calculated_and_the_percentages_are_kept(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'amount' => '200',
            'split_type' => 'percent',
            'weights' => [
                $this->members['Priyank']->id => '50',
                $this->members['Rahul']->id => '30',
                $this->members['Amit']->id => '20',
            ],
        ]))->assertSessionHasNoErrors();

        $shares = Expense::firstOrFail()->shares->keyBy('member_id');

        $this->assertSame('100.00', (string) $shares[$this->members['Priyank']->id]->amount);
        $this->assertSame('60.00', (string) $shares[$this->members['Rahul']->id]->amount);
        $this->assertSame('40.00', (string) $shares[$this->members['Amit']->id]->amount);
        $this->assertSame('30.00', (string) $shares[$this->members['Rahul']->id]->weight);
    }

    public function test_percentages_must_add_up_to_one_hundred(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'split_type' => 'percent',
            'weights' => [
                $this->members['Priyank']->id => '50',
                $this->members['Rahul']->id => '30',
                $this->members['Amit']->id => '10',
            ],
        ]))->assertSessionHasErrors('weights');

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_percentage_split_ignores_members_who_are_not_selected(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'amount' => '100',
            'split_type' => 'percent',
            'participants' => [$this->members['Priyank']->id, $this->members['Rahul']->id],
            'weights' => [
                $this->members['Priyank']->id => '75',
                $this->members['Rahul']->id => '25',
                $this->members['Amit']->id => '50',
            ],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(
            ['25.00', '75.00'],
            Expense::firstOrFail()->shares->pluck('amount')->map(fn ($a) => (string) $a)->sort()->values()->all(),
        );
    }

    public function test_shares_split_divides_in_proportion_and_never_loses_a_cent(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'amount' => '100',
            'split_type' => 'shares',
            'weights' => [
                $this->members['Priyank']->id => '2',
                $this->members['Rahul']->id => '1',
                $this->members['Amit']->id => '0',
            ],
        ]))->assertSessionHasNoErrors();

        $expense = Expense::firstOrFail();
        $shares = $expense->shares->keyBy('member_id');

        $this->assertCount(2, $shares);
        $this->assertSame('66.67', (string) $shares[$this->members['Priyank']->id]->amount);
        $this->assertSame('33.33', (string) $shares[$this->members['Rahul']->id]->amount);
        $this->assertSame('2.00', (string) $shares[$this->members['Priyank']->id]->weight);
    }

    public function test_shares_split_needs_at_least_one_share(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'split_type' => 'shares',
            'weights' => [$this->members['Priyank']->id => '0'],
        ]))->assertSessionHasErrors('weights');
    }

    public function test_negative_or_fractional_cent_weights_are_rejected(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'split_type' => 'shares',
            'weights' => [$this->members['Priyank']->id => '-1'],
        ]))->assertSessionHasErrors('weights.'.$this->members['Priyank']->id);

        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'split_type' => 'percent',
            'weights' => [$this->members['Priyank']->id => '33.333'],
        ]))->assertSessionHasErrors('weights.'.$this->members['Priyank']->id);
    }

    public function test_edit_form_shows_the_saved_percentages(): void
    {
        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'amount' => '200',
            'split_type' => 'percent',
            'weights' => [
                $this->members['Priyank']->id => '62.50',
                $this->members['Rahul']->id => '37.50',
            ],
            'participants' => [$this->members['Priyank']->id, $this->members['Rahul']->id],
        ]));

        $this->get(route('groups.expenses.edit', [$this->group, Expense::firstOrFail()]))
            ->assertOk()
            ->assertSee('value="62.50"', false)
            ->assertSee('id="split-percent" value="percent" checked', false);
    }
}
