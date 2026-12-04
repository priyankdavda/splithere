<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\Settlement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CollaborationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $alice;

    private User $bob;

    private ExpenseGroup $group;

    private Member $aliceMember;

    private Member $bobMember;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->owner = User::factory()->create(['name' => 'Owner']);
        $this->alice = User::factory()->create(['name' => 'Alice']);
        $this->bob = User::factory()->create(['name' => 'Bob']);

        $this->group = ExpenseGroup::factory()->ownedBy($this->owner)->sharedWith($this->alice)->sharedWith($this->bob)->create();
        $this->aliceMember = Member::factory()->for($this->group)->create(['name' => 'Alice', 'user_id' => $this->alice->id]);
        $this->bobMember = Member::factory()->for($this->group)->create(['name' => 'Bob', 'user_id' => $this->bob->id]);
    }

    /**
     * @return array<string, mixed>
     */
    private function expensePayload(Member $payer, string $title = 'Dinner'): array
    {
        return [
            'title' => $title,
            'amount' => '200',
            'paid_by_member_id' => $payer->id,
            'expense_date' => '2026-12-01',
            'split_type' => 'equal',
            'participants' => [$this->aliceMember->id, $this->bobMember->id],
        ];
    }

    public function test_each_member_adds_their_own_expense_and_it_records_who_added_it(): void
    {
        $this->actingAs($this->alice)->post(route('groups.expenses.store', $this->group), $this->expensePayload($this->aliceMember))
            ->assertSessionHasNoErrors();
        $this->actingAs($this->bob)->post(route('groups.expenses.store', $this->group), $this->expensePayload($this->bobMember, 'Taxi'));

        $this->assertDatabaseHas('expenses', ['title' => 'Dinner', 'created_by' => $this->alice->id]);
        $this->assertDatabaseHas('expenses', ['title' => 'Taxi', 'created_by' => $this->bob->id]);

        $this->get(route('groups.show', $this->group))->assertSee('added by Alice')->assertSee('added by Bob');
    }

    public function test_members_can_edit_and_delete_only_their_own_expenses(): void
    {
        $this->actingAs($this->alice)->post(route('groups.expenses.store', $this->group), $this->expensePayload($this->aliceMember));
        $expense = Expense::firstOrFail();

        $this->actingAs($this->bob)->get(route('groups.expenses.edit', [$this->group, $expense]))->assertForbidden();
        $this->put(route('groups.expenses.update', [$this->group, $expense]), $this->expensePayload($this->bobMember, 'Hacked'))->assertForbidden();
        $this->delete(route('groups.expenses.destroy', [$this->group, $expense]))->assertForbidden();
        $this->assertSame('Dinner', $expense->fresh()->title);

        $this->actingAs($this->alice)->get(route('groups.expenses.edit', [$this->group, $expense]))->assertOk();
        $this->put(route('groups.expenses.update', [$this->group, $expense]), $this->expensePayload($this->aliceMember, 'Dinner v2'))
            ->assertSessionHasNoErrors();
        $this->assertSame('Dinner v2', $expense->fresh()->title);
        $this->assertSame($this->alice->id, $expense->fresh()->created_by);

        $this->delete(route('groups.expenses.destroy', [$this->group, $expense]))->assertRedirect();
        $this->assertSoftDeleted($expense);
    }

    public function test_the_owner_can_edit_but_not_delete_someone_elses_expense(): void
    {
        $expense = Expense::factory()->for($this->group)->create(['paid_by_member_id' => $this->aliceMember->id, 'created_by' => $this->alice->id]);

        $this->actingAs($this->owner)->get(route('groups.expenses.edit', [$this->group, $expense]))->assertOk();
        $this->delete(route('groups.expenses.destroy', [$this->group, $expense]))->assertForbidden();
        $this->assertModelExists($expense);
    }

    public function test_the_owner_can_restore_deleted_expenses_and_payments_but_members_cannot(): void
    {
        $expense = Expense::factory()->for($this->group)->create(['title' => 'Lost dinner', 'paid_by_member_id' => $this->aliceMember->id, 'created_by' => $this->alice->id]);
        $this->actingAs($this->alice)->delete(route('groups.expenses.destroy', [$this->group, $expense]))->assertRedirect();
        $this->assertSoftDeleted($expense);

        $restoreUrl = route('groups.deleted.expenses.restore', [$this->group, $expense]);

        $this->actingAs($this->alice)->get(route('groups.deleted.index', $this->group))->assertForbidden();
        $this->post($restoreUrl)->assertForbidden();
        $this->assertSoftDeleted($expense);

        $this->actingAs($this->owner)->get(route('groups.deleted.index', $this->group))->assertOk()->assertSee('Lost dinner');
        $this->post($restoreUrl)->assertRedirect(route('groups.deleted.index', $this->group));
        $this->assertNotSoftDeleted($expense);
        $this->get(route('groups.show', $this->group))->assertSee('Lost dinner');
        $this->assertSame('expense.restored', $this->group->activityLogs()->latest('id')->firstOrFail()->action);

        $settlement = Settlement::factory()->for($this->group)->create([
            'from_member_id' => $this->aliceMember->id,
            'to_member_id' => $this->bobMember->id,
            'created_by' => $this->alice->id,
        ]);
        $this->actingAs($this->alice)->delete(route('groups.settlements.destroy', [$this->group, $settlement]));
        $this->actingAs($this->bob)->post(route('groups.deleted.settlements.restore', [$this->group, $settlement]))->assertForbidden();
        $this->actingAs($this->owner)->post(route('groups.deleted.settlements.restore', [$this->group, $settlement]))->assertRedirect();
        $this->assertNotSoftDeleted($settlement);
    }

    public function test_only_the_owner_can_edit_the_group(): void
    {
        $editUrl = route('groups.edit', $this->group);

        $this->actingAs($this->alice)->get(route('groups.show', $this->group))->assertOk()->assertDontSee($editUrl, false);
        $this->get($editUrl)->assertForbidden();
        $this->put(route('groups.update', $this->group), ['name' => 'Renamed', 'currency' => '$'])->assertForbidden();
        $this->assertNotSame('Renamed', $this->group->fresh()->name);

        $this->actingAs($this->owner)->get(route('groups.show', $this->group))->assertSee($editUrl, false);
        $this->get($editUrl)->assertOk();
        $this->put(route('groups.update', $this->group), ['name' => 'Renamed', 'currency' => '$'])->assertSessionHasNoErrors();
        $this->assertSame('Renamed', $this->group->fresh()->name);
    }

    public function test_the_owner_can_delete_old_expenses_that_have_no_recorded_author(): void
    {
        $expense = Expense::factory()->for($this->group)->create(['paid_by_member_id' => $this->aliceMember->id, 'created_by' => null]);

        $this->actingAs($this->bob)->delete(route('groups.expenses.destroy', [$this->group, $expense]))->assertForbidden();
        $this->actingAs($this->owner)->delete(route('groups.expenses.destroy', [$this->group, $expense]))->assertRedirect();
        $this->assertSoftDeleted($expense);
    }

    public function test_edit_and_delete_buttons_are_only_shown_to_those_allowed(): void
    {
        $expense = Expense::factory()->for($this->group)->create([
            'title' => 'Alice dinner',
            'paid_by_member_id' => $this->aliceMember->id,
            'created_by' => $this->alice->id,
        ]);
        $editUrl = route('groups.expenses.edit', [$this->group, $expense]);

        $deleteButton = "confirm('Delete this expense?')";

        $this->actingAs($this->alice)->get(route('groups.show', $this->group))->assertSee($editUrl, false)->assertSee($deleteButton, false);
        $this->actingAs($this->owner)->get(route('groups.show', $this->group))->assertSee($editUrl, false)->assertDontSee($deleteButton, false);
        $this->actingAs($this->bob)->get(route('groups.show', $this->group))->assertSee('Alice dinner')->assertDontSee($editUrl, false)->assertDontSee($deleteButton, false);
    }

    public function test_payments_can_be_deleted_only_by_who_recorded_them(): void
    {
        $this->actingAs($this->alice)->post(route('groups.settlements.store', $this->group), [
            'from_member_id' => $this->aliceMember->id,
            'to_member_id' => $this->bobMember->id,
            'amount' => '50',
            'settled_on' => '2026-12-02',
        ])->assertSessionHasNoErrors();
        $settlement = Settlement::firstOrFail();
        $this->assertSame($this->alice->id, $settlement->created_by);

        $this->actingAs($this->bob)->delete(route('groups.settlements.destroy', [$this->group, $settlement]))->assertForbidden();
        $this->assertModelExists($settlement);
        $this->actingAs($this->owner)->delete(route('groups.settlements.destroy', [$this->group, $settlement]))->assertForbidden();
        $this->assertModelExists($settlement);

        $this->actingAs($this->alice)->delete(route('groups.settlements.destroy', [$this->group, $settlement]))->assertRedirect();
        $this->assertSoftDeleted($settlement);
    }

    public function test_people_can_no_longer_be_added_by_typing_a_name(): void
    {
        $this->assertFalse(Route::has('groups.members.store'));
        $this->assertFalse(Route::has('groups.members.destroy-many'));
    }

    public function test_any_member_can_create_the_invite_link_but_only_the_owner_can_replace_or_switch_it_off(): void
    {
        $this->actingAs($this->alice)->post(route('groups.invite.store', $this->group))->assertSessionHas('status');
        $first = $this->group->fresh()->invite_token;
        $this->assertNotNull($first);

        $this->get(route('groups.show', $this->group))->assertSee(route('groups.join.show', $first), false);
        $this->actingAs($this->bob)->get(route('groups.show', $this->group))->assertSee(route('groups.join.show', $first), false);

        $this->actingAs($this->bob)->post(route('groups.invite.store', $this->group))->assertForbidden();
        $this->delete(route('groups.invite.destroy', $this->group))->assertForbidden();
        $this->assertSame($first, $this->group->fresh()->invite_token);

        $this->actingAs($this->owner)->post(route('groups.invite.store', $this->group))->assertSessionHas('status');
        $this->assertNotSame($first, $this->group->fresh()->invite_token);

        $this->delete(route('groups.invite.destroy', $this->group))->assertSessionHas('status');
        $this->assertNull($this->group->fresh()->invite_token);
    }

    public function test_guest_opening_an_invite_link_logs_in_and_lands_back_on_it(): void
    {
        $token = $this->group->refreshInviteToken();
        $newcomer = User::factory()->create(['email' => 'new@example.com', 'password' => 'secret-pass-1']);

        $this->get(route('groups.join.show', $token))->assertRedirect(route('login'));

        $this->post(route('login'), ['email' => 'new@example.com', 'password' => 'secret-pass-1'])
            ->assertRedirect(route('groups.join.show', $token));

        $this->assertFalse($this->group->hasAccess($newcomer));
    }

    public function test_registering_through_an_invite_link_returns_to_it(): void
    {
        $token = $this->group->refreshInviteToken();

        $this->get(route('groups.join.show', $token))->assertRedirect(route('login'));

        $this->post(route('register'), ['phone' => '9000000008',
            'name' => 'Dev',
            'email' => 'dev@example.com',
            'password' => 'a-strong-pass-123',
            'password_confirmation' => 'a-strong-pass-123',
        ])->assertRedirect(route('groups.join.show', $token));
    }

    public function test_asking_to_join_only_creates_a_pending_request(): void
    {
        $token = $this->group->refreshInviteToken();
        $newcomer = User::factory()->create(['name' => 'Charlie']);
        $members = $this->group->members()->count();

        $this->actingAs($newcomer)->get(route('groups.join.show', $token))->assertOk()->assertSee('Ask to join');
        $this->post(route('groups.join.store', $token))->assertRedirect(route('groups.join.show', $token));
        $this->post(route('groups.join.store', $token));

        $this->assertFalse($this->group->hasAccess($newcomer));
        $this->assertSame($members, $this->group->members()->count());
        $this->assertSame(1, $this->group->joinRequests()->where('user_id', $newcomer->id)->count());
        $this->assertSame(1, $this->group->activityLogs()->where('action', 'join.requested')->count());

        $this->get(route('groups.join.show', $token))->assertSee('Your request is sent');
        $this->get(route('groups.show', $this->group))->assertForbidden();
    }

    public function test_the_owner_sees_waiting_requests_and_accepting_makes_the_person_a_member(): void
    {
        $token = $this->group->refreshInviteToken();
        $newcomer = User::factory()->create(['name' => 'Charlie']);
        $this->actingAs($newcomer)->post(route('groups.join.store', $token));
        $joinRequest = $this->group->joinRequests()->firstOrFail();

        $this->actingAs($this->owner)->get(route('groups.show', $this->group))
            ->assertOk()->assertSee('Waiting for your answer')->assertSee('Charlie');
        $this->get(route('groups.index'))->assertSee('1 waiting');
        $this->actingAs($this->alice)->get(route('groups.show', $this->group))->assertDontSee('Waiting for your answer');

        $this->actingAs($this->owner)->post(route('groups.join-requests.accept', [$this->group, $joinRequest]))
            ->assertSessionHas('status');

        $this->assertTrue($this->group->hasAccess($newcomer));
        $this->assertFalse($this->group->isOwnedBy($newcomer));
        $this->assertDatabaseHas('members', ['expense_group_id' => $this->group->id, 'name' => 'Charlie', 'user_id' => $newcomer->id]);
        $this->assertDatabaseMissing('join_requests', ['id' => $joinRequest->id]);
        $this->assertDatabaseHas('activity_logs', ['expense_group_id' => $this->group->id, 'action' => 'join.accepted', 'user_id' => $this->owner->id]);

        $this->actingAs($newcomer)->get(route('groups.show', $this->group))->assertOk();
    }

    public function test_declining_keeps_the_person_out_and_they_cannot_ask_again(): void
    {
        $token = $this->group->refreshInviteToken();
        $newcomer = User::factory()->create();
        $this->actingAs($newcomer)->post(route('groups.join.store', $token));
        $joinRequest = $this->group->joinRequests()->firstOrFail();

        $this->actingAs($this->owner)->post(route('groups.join-requests.decline', [$this->group, $joinRequest]))
            ->assertSessionHas('status');

        $this->assertFalse($this->group->hasAccess($newcomer));
        $this->assertSame('declined', $joinRequest->fresh()->status);
        $this->assertDatabaseHas('activity_logs', ['expense_group_id' => $this->group->id, 'action' => 'join.declined']);

        $this->actingAs($newcomer)->get(route('groups.join.show', $token))->assertSee('declined your request');
        $this->post(route('groups.join.store', $token));
        $this->assertSame('declined', $joinRequest->fresh()->status);

        $this->actingAs($this->owner)->post(route('groups.join-requests.accept', [$this->group, $joinRequest]))->assertSessionHas('error');
        $this->assertFalse($this->group->hasAccess($newcomer));
        $this->get(route('groups.show', $this->group))->assertDontSee('Waiting for your answer');
    }

    public function test_only_the_owner_can_answer_requests(): void
    {
        $token = $this->group->refreshInviteToken();
        $newcomer = User::factory()->create();
        $this->actingAs($newcomer)->post(route('groups.join.store', $token));
        $joinRequest = $this->group->joinRequests()->firstOrFail();

        foreach ([$this->alice, $newcomer, User::factory()->create()] as $user) {
            $this->actingAs($user)->post(route('groups.join-requests.accept', [$this->group, $joinRequest]))->assertForbidden();
            $this->post(route('groups.join-requests.decline', [$this->group, $joinRequest]))->assertForbidden();
        }

        $this->assertSame('pending', $joinRequest->fresh()->status);
        $this->assertFalse($this->group->hasAccess($newcomer));
    }

    public function test_a_request_cannot_be_answered_through_another_group(): void
    {
        $token = $this->group->refreshInviteToken();
        $newcomer = User::factory()->create();
        $this->actingAs($newcomer)->post(route('groups.join.store', $token));
        $joinRequest = $this->group->joinRequests()->firstOrFail();

        $otherGroup = ExpenseGroup::factory()->ownedBy($this->owner)->create();

        $this->actingAs($this->owner)->post(route('groups.join-requests.accept', [$otherGroup, $joinRequest]))->assertNotFound();
        $this->assertFalse($otherGroup->hasAccess($newcomer));
    }

    public function test_accepting_relinks_an_old_member_row_with_the_same_name(): void
    {
        $token = $this->group->refreshInviteToken();
        $old = Member::factory()->for($this->group)->create(['name' => 'Rohit Sharma']);
        $returning = User::factory()->create(['name' => 'rohit sharma']);
        $count = $this->group->members()->count();
        $this->actingAs($returning)->post(route('groups.join.store', $token));

        $this->actingAs($this->owner)->post(route('groups.join-requests.accept', [$this->group, $this->group->joinRequests()->firstOrFail()]));

        $this->assertSame($returning->id, $old->fresh()->user_id);
        $this->assertSame($count, $this->group->members()->count());
    }

    public function test_a_removed_member_can_ask_again(): void
    {
        $token = $this->group->refreshInviteToken();
        $newcomer = User::factory()->create();
        $this->actingAs($newcomer)->post(route('groups.join.store', $token));
        $this->actingAs($this->owner)->post(route('groups.join-requests.accept', [$this->group, $this->group->joinRequests()->firstOrFail()]));

        $this->delete(route('groups.users.destroy', [$this->group, $newcomer]));
        $this->assertFalse($this->group->hasAccess($newcomer));

        $this->actingAs($newcomer)->post(route('groups.join.store', $token));
        $this->assertSame('pending', $this->group->joinRequests()->where('user_id', $newcomer->id)->firstOrFail()->status);
    }

    public function test_a_wrong_or_switched_off_link_is_not_found(): void
    {
        $token = $this->group->refreshInviteToken();
        $newcomer = User::factory()->create();

        $this->actingAs($newcomer)->get(route('groups.join.show', 'not-a-real-token'))->assertNotFound();

        $this->group->disableInvite();
        $this->get(route('groups.join.show', $token))->assertNotFound();
        $this->post(route('groups.join.store', $token))->assertNotFound();
        $this->assertDatabaseCount('join_requests', 0);
    }

    public function test_an_existing_member_opening_the_link_just_goes_to_the_group(): void
    {
        $token = $this->group->refreshInviteToken();

        $this->actingAs($this->alice)->get(route('groups.join.show', $token))->assertRedirect(route('groups.show', $this->group));
        $this->post(route('groups.join.store', $token))->assertRedirect(route('groups.show', $this->group));

        $this->assertDatabaseCount('join_requests', 0);
    }

    public function test_the_expense_list_shows_each_persons_own_share(): void
    {
        $expense = Expense::factory()->for($this->group)->create([
            'title' => 'Dinner',
            'amount' => '300.00',
            'paid_by_member_id' => $this->aliceMember->id,
        ]);
        $expense->shares()->create(['member_id' => $this->aliceMember->id, 'amount' => '100.00']);
        $expense->shares()->create(['member_id' => $this->bobMember->id, 'amount' => '200.00']);

        $this->actingAs($this->alice)->get(route('groups.show', $this->group))->assertSee('you get ₹ 200.00');
        $this->actingAs($this->bob)->get(route('groups.show', $this->group))->assertSee('you owe ₹ 200.00');
        $this->actingAs($this->owner)->get(route('groups.show', $this->group))->assertSee('not involved');
    }

    public function test_the_add_expense_form_preselects_me_as_the_payer(): void
    {
        $this->actingAs($this->bob)->get(route('groups.expenses.create', $this->group))
            ->assertOk()
            ->assertSee('value="'.$this->bobMember->id.'" selected', false);
    }

    public function test_each_person_gets_a_plain_language_summary_of_what_they_owe_or_are_owed(): void
    {
        $expense = Expense::factory()->for($this->group)->create(['amount' => '300.00', 'paid_by_member_id' => $this->aliceMember->id]);
        $expense->shares()->create(['member_id' => $this->aliceMember->id, 'amount' => '100.00']);
        $expense->shares()->create(['member_id' => $this->bobMember->id, 'amount' => '200.00']);

        $this->actingAs($this->bob)->get(route('groups.show', $this->group))
            ->assertSee('You need to pay')->assertSee('I paid this')->assertSee('₹ 200.00');
        $this->actingAs($this->alice)->get(route('groups.show', $this->group))
            ->assertSee('needs to pay you')->assertSee('I received this');
    }

    public function test_an_empty_group_shows_the_getting_started_steps(): void
    {
        $this->actingAs($this->alice)->get(route('groups.show', $this->group))
            ->assertSee('Get started in 3 steps')->assertSee('all settled up');
    }

    public function test_the_new_expense_form_opens_in_quick_mode_with_sensible_defaults(): void
    {
        $page = $this->actingAs($this->bob)->get(route('groups.expenses.create', $this->group));

        $page->assertOk()->assertSee('Quick add')->assertSee('Customize')
            ->assertSee('value="'.$this->bobMember->id.'" selected', false);
        foreach ([$this->aliceMember, $this->bobMember] as $member) {
            $this->assertMatchesRegularExpression('/id="participant-'.$member->id.'"\s+checked/', $page->getContent());
        }
    }

    public function test_editing_an_expense_shows_the_full_form_not_quick_mode(): void
    {
        $expense = Expense::factory()->for($this->group)->create(['paid_by_member_id' => $this->bobMember->id, 'created_by' => $this->bob->id]);

        $this->actingAs($this->bob)->get(route('groups.expenses.edit', [$this->group, $expense]))
            ->assertOk()->assertDontSee('Quick add');
    }

    public function test_people_who_left_are_listed_in_the_group_but_not_offered_for_new_expenses_or_payments(): void
    {
        Member::factory()->for($this->group)->create(['name' => 'Gone Guy']);

        $this->actingAs($this->bob)->get(route('groups.expenses.create', $this->group))
            ->assertOk()->assertDontSee('Gone Guy')->assertSee('Alice');
        $this->get(route('groups.settlements.create', $this->group))->assertOk()->assertDontSee('Gone Guy');
        $this->get(route('groups.show', $this->group))->assertSee('Gone Guy')->assertSee('left the group');
    }

    public function test_an_old_expense_still_shows_the_person_who_left_when_it_is_edited(): void
    {
        $gone = Member::factory()->for($this->group)->create(['name' => 'Gone Guy']);
        $expense = Expense::factory()->for($this->group)->create(['paid_by_member_id' => $this->bobMember->id, 'created_by' => $this->bob->id]);
        $expense->shares()->create(['member_id' => $gone->id, 'amount' => $expense->amount]);

        $this->actingAs($this->bob)->get(route('groups.expenses.edit', [$this->group, $expense]))
            ->assertOk()->assertSee('Gone Guy')->assertSee('left the group');
        $this->get(route('groups.show', $this->group))->assertSee('Gone Guy');
    }
}
