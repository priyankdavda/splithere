<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $friend;

    private ExpenseGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->owner = User::factory()->create(['name' => 'Owner']);
        $this->friend = User::factory()->create(['name' => 'Friend']);
        $this->group = ExpenseGroup::factory()->ownedBy($this->owner)->sharedWith($this->friend)->create(['name' => 'Goa']);

        $ownerMember = Member::factory()->for($this->group)->create(['name' => 'Owner', 'user_id' => $this->owner->id]);
        $friendMember = Member::factory()->for($this->group)->create(['name' => 'Friend', 'user_id' => $this->friend->id]);

        $expense = Expense::factory()->for($this->group)->create([
            'paid_by_member_id' => $ownerMember->id,
            'amount' => '1000.00',
            'expense_date' => '2026-12-01',
        ]);
        $expense->shares()->create(['member_id' => $ownerMember->id, 'amount' => '500.00']);
        $expense->shares()->create(['member_id' => $friendMember->id, 'amount' => '500.00']);
    }

    public function test_the_group_list_shows_each_persons_overall_position(): void
    {
        $this->actingAs($this->owner)->get(route('groups.index'))
            ->assertOk()->assertSee('You are owed')->assertSee('₹ 500.00')->assertSee('you get ₹ 500.00');

        $this->actingAs($this->friend)->get(route('groups.index'))
            ->assertOk()->assertSee('you owe ₹ 500.00');
    }

    public function test_positions_are_kept_separate_per_currency(): void
    {
        $dollars = ExpenseGroup::factory()->ownedBy($this->owner)->create(['currency' => '$']);
        Member::factory()->for($dollars)->create(['user_id' => $this->owner->id]);

        $this->actingAs($this->owner)->get(route('groups.index'))->assertSee('$ 0.00')->assertSee('₹ 500.00');
    }

    public function test_the_group_page_has_payer_and_monthly_charts(): void
    {
        $this->actingAs($this->owner)->get(route('groups.show', $this->group))
            ->assertOk()->assertSee('Who paid how much')->assertSee('Spending by month')->assertSee('Dec 2026');
    }

    public function test_the_print_summary_lists_everything_and_is_members_only(): void
    {
        $this->actingAs($this->owner)->get(route('groups.summary', $this->group))
            ->assertOk()
            ->assertSee('Print / Save as PDF')
            ->assertSee('Who pays whom')
            ->assertSee('Friend')
            ->assertSee('₹ 1,000.00');

        $this->actingAs(User::factory()->create())->get(route('groups.summary', $this->group))->assertForbidden();
    }
}
