<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private ExpenseGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->owner = User::factory()->create(['name' => 'Owner']);
        $this->group = ExpenseGroup::factory()->ownedBy($this->owner)->create();
        $this->actingAs($this->owner);
    }

    public function test_owner_can_give_access_by_email_and_a_member_is_created(): void
    {
        $friend = User::factory()->create(['name' => 'Rahul', 'email' => 'rahul@example.com']);

        $this->post(route('groups.users.store', $this->group), ['email' => 'rahul@example.com'])
            ->assertSessionHas('status');

        $this->assertTrue($this->group->hasAccess($friend));
        $this->assertFalse($this->group->isOwnedBy($friend));
        $this->assertDatabaseHas('members', ['expense_group_id' => $this->group->id, 'name' => 'Rahul', 'user_id' => $friend->id]);
        $this->assertDatabaseHas('activity_logs', ['expense_group_id' => $this->group->id, 'action' => 'access.granted', 'user_id' => $this->owner->id]);
    }

    public function test_access_links_the_existing_member_with_the_same_name(): void
    {
        $existing = Member::factory()->for($this->group)->create(['name' => 'rahul']);
        $friend = User::factory()->create(['name' => 'Rahul']);

        $this->post(route('groups.users.store', $this->group), ['email' => $friend->email]);

        $this->assertSame($friend->id, $existing->fresh()->user_id);
        $this->assertSame(1, $this->group->members()->count());
    }

    public function test_access_does_not_steal_a_member_already_linked_to_someone_else(): void
    {
        Member::factory()->for($this->group)->create(['name' => 'Rahul', 'user_id' => User::factory()->create()->id]);
        $friend = User::factory()->create(['name' => 'Rahul', 'email' => 'second@example.com']);

        $this->post(route('groups.users.store', $this->group), ['email' => 'second@example.com'])->assertSessionHas('status');

        $this->assertSame(2, $this->group->members()->count());
        $this->assertDatabaseHas('members', ['expense_group_id' => $this->group->id, 'name' => 'Rahul (second@example.com)', 'user_id' => $friend->id]);
    }

    public function test_unknown_email_and_duplicate_access_are_rejected(): void
    {
        $friend = User::factory()->create();
        $this->group->users()->attach($friend->id, ['role' => 'member']);

        $this->post(route('groups.users.store', $this->group), ['email' => 'nobody@example.com'])->assertSessionHasErrors('email');
        $this->post(route('groups.users.store', $this->group), ['email' => $friend->email])->assertSessionHasErrors('email');
        $this->post(route('groups.users.store', $this->group), ['email' => 'not-an-email'])->assertSessionHasErrors('email');

        $this->assertSame(2, $this->group->users()->count());
    }

    public function test_shared_user_can_work_in_the_group_but_not_manage_access(): void
    {
        $friend = User::factory()->create();
        $other = User::factory()->create();
        $this->group->users()->attach($friend->id, ['role' => 'member']);
        $member = Member::factory()->for($this->group)->create();

        $this->actingAs($friend);

        $this->get(route('groups.show', $this->group))->assertOk()->assertDontSee('Give access by email');
        $this->post(route('groups.expenses.store', $this->group), [
            'title' => 'Tea',
            'amount' => '20',
            'paid_by_member_id' => $member->id,
            'expense_date' => '2026-12-01',
            'split_type' => 'equal',
            'participants' => [$member->id],
        ])->assertRedirect(route('groups.show', $this->group));

        $this->assertSame($friend->id, $this->group->activityLogs()->where('action', 'expense.created')->firstOrFail()->user_id);

        $this->post(route('groups.users.store', $this->group), ['email' => $other->email])->assertForbidden();
        $this->delete(route('groups.users.destroy', [$this->group, $this->owner]))->assertForbidden();
        $this->assertFalse($this->group->hasAccess($other));
        $this->assertTrue($this->group->hasAccess($this->owner));
    }

    public function test_group_shows_up_in_the_shared_users_list(): void
    {
        $friend = User::factory()->create();
        $this->group->users()->attach($friend->id, ['role' => 'member']);

        $this->actingAs($friend)->get(route('groups.index'))->assertOk()->assertSee($this->group->name);
    }

    public function test_owner_can_take_access_away_and_history_is_kept(): void
    {
        $friend = User::factory()->create(['name' => 'Rahul']);
        $this->post(route('groups.users.store', $this->group), ['email' => $friend->email]);
        $member = $this->group->members()->where('user_id', $friend->id)->firstOrFail();
        Expense::factory()->for($this->group)->create(['paid_by_member_id' => $member->id]);

        $this->delete(route('groups.users.destroy', [$this->group, $friend]))->assertSessionHas('status');

        $this->assertFalse($this->group->hasAccess($friend));
        $this->assertNull($member->fresh()->user_id);
        $this->assertSame(1, $this->group->expenses()->count());
        $this->assertDatabaseHas('activity_logs', ['expense_group_id' => $this->group->id, 'action' => 'access.revoked']);

        $this->actingAs($friend)->get(route('groups.show', $this->group))->assertForbidden();
    }

    public function test_the_owner_cannot_be_removed(): void
    {
        $this->delete(route('groups.users.destroy', [$this->group, $this->owner]))->assertSessionHas('error');

        $this->assertTrue($this->group->isOwnedBy($this->owner));
    }

    public function test_activity_log_shows_who_did_what(): void
    {
        $this->group->logActivity('group.updated', 'Group details were updated.');

        $this->get(route('groups.activity.index', $this->group))
            ->assertOk()
            ->assertSee('Group details were updated.')
            ->assertSee('by Owner');
    }
}
