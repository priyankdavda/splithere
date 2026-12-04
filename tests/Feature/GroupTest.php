<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GroupTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        $this->user = User::factory()->create(['name' => 'Owner Person']);
        $this->actingAs($this->user);
    }

    private function group(array $attributes = []): ExpenseGroup
    {
        return ExpenseGroup::factory()->ownedBy($this->user)->create($attributes);
    }

    public function test_root_redirects_to_groups(): void
    {
        $this->get('/')->assertRedirect(route('groups.index'));
    }

    public function test_group_is_created_with_the_creator_as_owner_and_member(): void
    {
        $response = $this->post(route('groups.store'), [
            'name' => 'Goa Trip',
            'currency' => '₹',
            'members' => "Priyank\nRahul, Amit\n  priyank-two  \nowner person\n",
        ]);

        $group = ExpenseGroup::firstOrFail();

        $response->assertRedirect(route('groups.show', $group));
        $this->assertTrue($group->isOwnedBy($this->user));
        $this->assertSame([$this->user->name], $group->members->pluck('name')->all());
        $this->assertSame($this->user->id, $group->members->firstOrFail()->user_id);
        $this->assertSame(1, $group->activityLogs()->where('action', 'group.created')->count());
    }

    public function test_group_requires_a_name(): void
    {
        $this->post(route('groups.store'), ['name' => ''])->assertSessionHasErrors('name');

        $this->assertDatabaseCount('expense_groups', 0);
    }

    public function test_group_defaults_to_rupee_currency(): void
    {
        $this->post(route('groups.store'), ['name' => 'Flat 302']);

        $this->assertSame('₹', ExpenseGroup::firstOrFail()->currency);
    }

    public function test_group_list_only_shows_my_groups(): void
    {
        $this->group(['name' => 'Manali Trip']);
        ExpenseGroup::factory()->ownedBy(User::factory()->create())->create(['name' => 'Secret Party']);

        $this->get(route('groups.index'))->assertOk()->assertSee('Manali Trip')->assertDontSee('Secret Party');
    }

    public function test_group_can_be_updated_and_the_change_is_logged_with_who_did_it(): void
    {
        $group = $this->group(['name' => 'Old']);

        $this->put(route('groups.update', $group), ['name' => 'New', 'currency' => '$'])
            ->assertRedirect(route('groups.show', $group));

        $this->assertSame('New', $group->fresh()->name);
        $this->assertSame('$', $group->fresh()->currency);
        $this->assertDatabaseHas('activity_logs', [
            'expense_group_id' => $group->id,
            'action' => 'group.updated',
            'user_id' => $this->user->id,
        ]);
    }

    public function test_group_with_expenses_can_be_deleted_by_the_owner(): void
    {
        $group = $this->group();
        $member = Member::factory()->for($group)->create();
        $expense = Expense::factory()->for($group)->create(['paid_by_member_id' => $member->id]);
        $expense->shares()->create(['member_id' => $member->id, 'amount' => $expense->amount]);

        $this->delete(route('groups.destroy', $group))->assertRedirect(route('groups.index'));

        $this->assertSoftDeleted($group);
        $this->assertSoftDeleted($expense);
        $this->assertSame(0, ExpenseGroup::count());
        $this->assertDatabaseCount('members', 1);
        $this->assertDatabaseCount('expense_shares', 1);
        $this->get(route('groups.show', $group))->assertNotFound();
    }

    public function test_only_the_owner_can_delete_a_group(): void
    {
        $group = ExpenseGroup::factory()->ownedBy(User::factory()->create())->sharedWith($this->user)->create();

        $this->delete(route('groups.destroy', $group))->assertForbidden();

        $this->assertModelExists($group);
    }

    public function test_pages_render_with_data(): void
    {
        $group = $this->group(['name' => 'Manali Trip']);
        $member = Member::factory()->for($group)->create(['name' => 'Priyank']);
        Expense::factory()->for($group)->create(['paid_by_member_id' => $member->id, 'title' => 'Cabin stay']);

        $this->get(route('groups.index'))->assertOk()->assertSee('Manali Trip');
        $this->get(route('groups.show', $group))->assertOk()->assertSee('Cabin stay')->assertSee('Priyank');
        $this->get(route('groups.create'))->assertOk();
        $this->get(route('groups.edit', $group))->assertOk();
        $this->get(route('groups.activity.index', $group))->assertOk();
    }

    public function test_someone_without_access_cannot_use_a_group(): void
    {
        $group = ExpenseGroup::factory()->ownedBy(User::factory()->create())->create();
        $member = Member::factory()->for($group)->create();
        $expense = Expense::factory()->for($group)->create(['paid_by_member_id' => $member->id]);

        $this->get(route('groups.show', $group))->assertForbidden();
        $this->get(route('groups.edit', $group))->assertForbidden();
        $this->put(route('groups.update', $group), ['name' => 'Hacked'])->assertForbidden();
        $this->delete(route('groups.destroy', $group))->assertForbidden();
        $this->get(route('groups.expenses.create', $group))->assertForbidden();
        $this->delete(route('groups.expenses.destroy', [$group, $expense]))->assertForbidden();
        $this->post(route('groups.users.store', $group), ['email' => 'eve@example.com'])->assertForbidden();
        $this->get(route('groups.activity.index', $group))->assertForbidden();
        $this->get(route('groups.export', $group))->assertForbidden();

        $this->assertNotSame('Hacked', $group->fresh()->name);
        $this->assertModelExists($expense);
        $this->assertSame(1, $group->members()->count());
    }
}
