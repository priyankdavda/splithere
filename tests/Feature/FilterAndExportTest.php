<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FilterAndExportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private ExpenseGroup $group;

    private Member $priyank;

    private Member $rahul;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        $this->group = ExpenseGroup::factory()->ownedBy($this->user)->create(['name' => 'Goa Trip']);
        $this->priyank = Member::factory()->for($this->group)->create(['name' => 'Priyank']);
        $this->rahul = Member::factory()->for($this->group)->create(['name' => 'Rahul']);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function expense(Member $payer, string $title, string $amount, ?string $category = null, array $attributes = []): Expense
    {
        $expense = Expense::factory()->for($this->group)->create(array_merge([
            'paid_by_member_id' => $payer->id,
            'title' => $title,
            'amount' => $amount,
            'category' => $category,
        ], $attributes));

        $expense->shares()->create(['member_id' => $this->priyank->id, 'amount' => $amount / 2]);
        $expense->shares()->create(['member_id' => $this->rahul->id, 'amount' => $amount / 2]);

        return $expense;
    }

    public function test_expenses_can_be_searched_by_title_and_notes(): void
    {
        $this->expense($this->priyank, 'Beach shack dinner', '500', 'Food');
        $this->expense($this->priyank, 'Taxi', '300', 'Travel', ['notes' => 'airport pickup']);

        $this->get(route('groups.show', [$this->group, 'q' => 'shack']))
            ->assertOk()->assertSee('Beach shack dinner')->assertDontSee('Taxi');

        $this->get(route('groups.show', [$this->group, 'q' => 'airport']))
            ->assertOk()->assertSee('Taxi')->assertDontSee('Beach shack dinner');
    }

    public function test_expenses_can_be_filtered_by_category_and_payer(): void
    {
        $this->expense($this->priyank, 'Dinner', '500', 'Food');
        $this->expense($this->rahul, 'Lunch', '200', 'Food');
        $this->expense($this->rahul, 'Cab', '100', 'Travel');

        $this->get(route('groups.show', [$this->group, 'category' => 'Food']))
            ->assertOk()->assertSee('Dinner')->assertSee('Lunch')->assertDontSee('Cab');

        $this->get(route('groups.show', [$this->group, 'paid_by' => $this->rahul->id]))
            ->assertOk()->assertSee('Lunch')->assertSee('Cab')->assertDontSee('Dinner');

        $this->get(route('groups.show', [$this->group, 'category' => 'Food', 'paid_by' => $this->rahul->id]))
            ->assertOk()->assertSee('Lunch')->assertDontSee('Dinner')->assertDontSee('Cab');
    }

    public function test_filtering_does_not_change_balances_or_totals(): void
    {
        $this->expense($this->priyank, 'Dinner', '500', 'Food');
        $this->expense($this->rahul, 'Cab', '100', 'Travel');

        $this->get(route('groups.show', [$this->group, 'category' => 'Travel']))
            ->assertOk()
            ->assertSee('₹ 600.00')
            ->assertSee('showing 1 of 2');
    }

    public function test_filters_with_no_match_show_a_message(): void
    {
        $this->expense($this->priyank, 'Dinner', '500', 'Food');

        $this->get(route('groups.show', [$this->group, 'q' => 'nothing like this']))
            ->assertOk()->assertSee('No expenses match these filters.');
    }

    public function test_category_summary_groups_spending_and_labels_uncategorised_as_other(): void
    {
        $this->expense($this->priyank, 'Dinner', '300', 'Food');
        $this->expense($this->priyank, 'Lunch', '100', 'Food');
        $this->expense($this->priyank, 'Mystery', '100', null);

        $this->get(route('groups.show', $this->group))
            ->assertOk()
            ->assertSee('Spending by category')
            ->assertSeeInOrder(['Food', '₹ 400.00', '80%'])
            ->assertSeeInOrder(['Other', '₹ 100.00', '20%']);
    }

    public function test_expenses_csv_has_one_column_per_member(): void
    {
        $this->expense($this->priyank, 'Dinner', '500', 'Food', ['expense_date' => '2026-12-01']);

        $response = $this->get(route('groups.export', [$this->group, 'type' => 'expenses']));

        $response->assertOk()->assertDownload('goa-trip-expenses.csv');

        $lines = preg_split('/\r?\n/', trim(ltrim($response->streamedContent(), "\xEF\xBB\xBF")));

        $this->assertSame('Date,Title,Category,Notes,"Paid by",Amount,"Split type",Priyank,Rahul', $lines[0]);
        $this->assertSame('2026-12-01,Dinner,Food,,Priyank,500.00,equal,250.00,250.00', $lines[1]);
    }

    public function test_balances_csv_lists_each_member(): void
    {
        $this->expense($this->priyank, 'Dinner', '500', 'Food');

        $csv = $this->get(route('groups.export', [$this->group, 'type' => 'balances']))->assertOk()->streamedContent();

        $this->assertStringContainsString('Priyank,500.00,250.00,0.00,0.00,250.00', $csv);
        $this->assertStringContainsString('Rahul,0.00,250.00,0.00,0.00,-250.00', $csv);
    }

    public function test_unknown_export_type_falls_back_to_expenses(): void
    {
        $this->get(route('groups.export', [$this->group, 'type' => 'secrets']))
            ->assertOk()
            ->assertDownload('goa-trip-expenses.csv');
    }

    public function test_csv_neutralises_spreadsheet_formulas(): void
    {
        $this->expense($this->priyank, '=HYPERLINK("http://evil.example")', '100', '+cmd');

        $csv = $this->get(route('groups.export', $this->group))->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'+cmd", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }
}
