<?php

namespace Tests\Feature;

use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\User;
use App\Notifications\GroupNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAndNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $alice;

    private User $bob;

    private ExpenseGroup $group;

    private Member $ownerMember;

    private Member $aliceMember;

    private Member $bobMember;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');

        $this->owner = User::factory()->create(['name' => 'Owner']);
        $this->alice = User::factory()->create(['name' => 'Alice']);
        $this->bob = User::factory()->create(['name' => 'Bob']);
        $this->group = ExpenseGroup::factory()->ownedBy($this->owner)->sharedWith($this->alice)->sharedWith($this->bob)->create(['name' => 'Goa']);
        $this->ownerMember = Member::factory()->for($this->group)->create(['name' => 'Owner', 'user_id' => $this->owner->id]);
        $this->aliceMember = Member::factory()->for($this->group)->create(['name' => 'Alice', 'user_id' => $this->alice->id]);
        $this->bobMember = Member::factory()->for($this->group)->create(['name' => 'Bob', 'user_id' => $this->bob->id]);
    }

    // ---- profile -----------------------------------------------------------

    public function test_the_profile_page_needs_a_login_and_renders(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->actingAs($this->alice)->get(route('profile.edit'))->assertOk()->assertSee('My profile')->assertSee('Change password');
    }

    public function test_name_and_photo_can_be_changed_and_the_photo_is_served_to_signed_in_users(): void
    {
        $this->actingAs($this->alice)->put(route('profile.update'), ['phone' => '9876543210',
            'name' => 'Alice Sharma',
            'photo' => UploadedFile::fake()->image('me.jpg'),
        ])->assertRedirect(route('profile.edit'));

        $this->alice->refresh();
        $this->assertSame('Alice Sharma', $this->alice->name);
        Storage::disk('local')->assertExists($this->alice->photo_path);
        $this->assertStringContainsString('/users/'.$this->alice->id.'/photo', $this->alice->photoUrl());

        $this->actingAs($this->bob)->get(route('users.photo', $this->alice))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('groups.show', $this->group))->assertSee('/users/'.$this->alice->id.'/photo', false);

        auth()->logout();
        $this->get(route('users.photo', $this->alice))->assertRedirect(route('login'));
    }

    public function test_replacing_or_removing_the_photo_deletes_the_old_file(): void
    {
        $this->actingAs($this->alice)->put(route('profile.update'), ['phone' => '9876543210', 'name' => 'Alice', 'photo' => UploadedFile::fake()->image('a.jpg')]);
        $first = $this->alice->fresh()->photo_path;

        $this->put(route('profile.update'), ['phone' => '9876543210', 'name' => 'Alice', 'photo' => UploadedFile::fake()->image('b.png')]);
        $second = $this->alice->fresh()->photo_path;
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);

        $this->put(route('profile.update'), ['phone' => '9876543210', 'name' => 'Alice', 'remove_photo' => '1']);
        $this->assertNull($this->alice->fresh()->photo_path);
        Storage::disk('local')->assertMissing($second);
        $this->get(route('users.photo', $this->alice))->assertNotFound();
    }

    public function test_bad_photos_and_empty_names_are_refused(): void
    {
        $this->actingAs($this->alice)->put(route('profile.update'), ['phone' => '9876543210', 'name' => 'Alice', 'photo' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('photo');
        $this->put(route('profile.update'), ['phone' => '9876543210', 'name' => 'Alice', 'photo' => UploadedFile::fake()->image('huge.jpg')->size(3000)])
            ->assertSessionHasErrors('photo');
        $this->put(route('profile.update'), ['phone' => '9876543210', 'name' => ''])->assertSessionHasErrors('name');
    }

    public function test_a_new_name_is_carried_into_groups_unless_it_clashes(): void
    {
        $this->actingAs($this->alice)->put(route('profile.update'), ['phone' => '9876543210', 'name' => 'Alicia']);
        $this->assertSame('Alicia', $this->aliceMember->fresh()->name);

        $this->put(route('profile.update'), ['phone' => '9876543210', 'name' => 'Bob']);
        $this->assertSame('Alicia', $this->aliceMember->fresh()->name);
        $this->assertSame('Bob', $this->alice->fresh()->name);
    }

    public function test_the_password_can_only_be_changed_with_the_current_one(): void
    {
        $user = User::factory()->create(['password' => 'old-password-1']);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'wrong', 'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('profile.password'), [
            'current_password' => 'old-password-1', 'password' => 'short', 'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->put(route('profile.password'), [
            'current_password' => 'old-password-1', 'password' => 'brand-new-pass-9', 'password_confirmation' => 'brand-new-pass-9',
        ])->assertSessionHas('status', 'Password changed.');

        auth()->logout();
        $this->post(route('login'), ['email' => $user->email, 'password' => 'brand-new-pass-9'])->assertRedirect(route('groups.index'));
    }

    public function test_registering_with_an_optional_photo(): void
    {
        $this->post(route('register'), ['phone' => '9000000005',
            'name' => 'Dev', 'email' => 'dev@example.com',
            'password' => 'a-strong-pass-123', 'password_confirmation' => 'a-strong-pass-123',
            'photo' => UploadedFile::fake()->image('dev.png'),
        ])->assertRedirect(route('groups.index'));

        $dev = User::where('email', 'dev@example.com')->firstOrFail();
        Storage::disk('local')->assertExists($dev->photo_path);

        auth()->logout();
        $this->post(route('register'), ['phone' => '9000000006',
            'name' => 'No Photo', 'email' => 'nophoto@example.com',
            'password' => 'a-strong-pass-123', 'password_confirmation' => 'a-strong-pass-123',
        ])->assertRedirect(route('groups.index'));
        $this->assertNull(User::where('email', 'nophoto@example.com')->firstOrFail()->photo_path);

        auth()->logout();
        $this->post(route('register'), ['phone' => '9000000007',
            'name' => 'Bad', 'email' => 'bad@example.com',
            'password' => 'a-strong-pass-123', 'password_confirmation' => 'a-strong-pass-123',
            'photo' => UploadedFile::fake()->create('virus.exe', 5, 'application/x-msdownload'),
        ])->assertSessionHasErrors('photo');
    }

    // ---- notifications -----------------------------------------------------

    public function test_the_owner_is_notified_of_a_join_request_and_the_requester_of_the_answer(): void
    {
        $token = $this->group->refreshInviteToken();
        $newcomer = User::factory()->create(['name' => 'Charlie']);

        $this->actingAs($newcomer)->post(route('groups.join.store', $token));

        $this->assertSame(1, $this->owner->notifications()->count());
        $this->assertSame(0, $this->alice->notifications()->count());
        $this->assertStringContainsString('Charlie wants to join', $this->owner->notifications->first()->data['body']);

        $this->actingAs($this->owner)->post(route('groups.join-requests.accept', [$this->group, $this->group->joinRequests()->firstOrFail()]));

        $this->assertSame('You are in!', $newcomer->notifications()->firstOrFail()->data['title']);
        $this->assertSame(1, $this->owner->notifications()->count());
    }

    public function test_a_declined_person_is_told(): void
    {
        $token = $this->group->refreshInviteToken();
        $newcomer = User::factory()->create();
        $this->actingAs($newcomer)->post(route('groups.join.store', $token));

        $this->actingAs($this->owner)->post(route('groups.join-requests.decline', [$this->group, $this->group->joinRequests()->firstOrFail()]));

        $this->assertSame('Request declined', $newcomer->notifications()->firstOrFail()->data['title']);
    }

    public function test_people_in_a_new_expense_are_told_what_it_means_for_them_but_not_the_author(): void
    {
        $this->actingAs($this->alice)->post(route('groups.expenses.store', $this->group), [
            'title' => 'Dinner', 'amount' => '300', 'paid_by_member_id' => $this->aliceMember->id,
            'expense_date' => '2026-12-01', 'split_type' => 'equal',
            'participants' => [$this->aliceMember->id, $this->bobMember->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, $this->alice->notifications()->count());
        $this->assertSame(0, $this->owner->notifications()->count());

        $note = $this->bob->notifications()->firstOrFail()->data;
        $this->assertStringContainsString('Alice added "Dinner" (₹ 300.00). You owe ₹ 150.00.', $note['body']);
        $this->assertStringStartsWith('/groups/'.$this->group->id.'/expenses/', $note['url']);
    }

    public function test_a_payment_notifies_the_other_person(): void
    {
        $this->actingAs($this->bob)->post(route('groups.settlements.store', $this->group), [
            'from_member_id' => $this->bobMember->id, 'to_member_id' => $this->aliceMember->id,
            'amount' => '50', 'settled_on' => '2026-12-02',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, $this->bob->notifications()->count());
        $this->assertStringContainsString('Bob paid ₹ 50.00 to Alice', $this->alice->notifications()->firstOrFail()->data['body']);
    }

    public function test_being_added_or_removed_by_the_owner_is_notified(): void
    {
        $newcomer = User::factory()->create(['email' => 'new@example.com']);

        $this->actingAs($this->owner)->post(route('groups.users.store', $this->group), ['email' => 'new@example.com']);
        $this->assertSame('Added to a group', $newcomer->notifications()->firstOrFail()->data['title']);

        $this->delete(route('groups.users.destroy', [$this->group, $newcomer]));
        $this->assertSame(2, $newcomer->notifications()->count());
    }

    public function test_the_bell_shows_unread_count_and_opening_marks_it_read(): void
    {
        $this->actingAs($this->alice)->post(route('groups.expenses.store', $this->group), [
            'title' => 'Taxi', 'amount' => '100', 'paid_by_member_id' => $this->aliceMember->id,
            'expense_date' => '2026-12-01', 'split_type' => 'equal', 'participants' => [$this->aliceMember->id, $this->bobMember->id],
        ]);

        $notification = $this->bob->notifications()->firstOrFail();

        $this->actingAs($this->bob)->get(route('groups.index'))
            ->assertSee('class="bell-count"', false)->assertSee('New expense in Goa');

        $this->get(route('notifications.open', $notification->id))->assertRedirect($notification->data['url']);
        $this->assertNotNull($notification->fresh()->read_at);

        $this->get(route('groups.index'))->assertDontSee('class="bell-count"', false);
        $this->get(route('notifications.index'))->assertOk()->assertSee('New expense in Goa');
    }

    public function test_mark_all_as_read(): void
    {
        $this->owner->notify(new GroupNotice('One', 'a', '/groups'));
        $this->owner->notify(new GroupNotice('Two', 'b', '/groups'));

        $this->actingAs($this->owner)->post(route('notifications.read-all'))->assertRedirect();

        $this->assertSame(0, $this->owner->unreadNotifications()->count());
    }

    public function test_nobody_can_open_someone_elses_notification_and_urls_stay_inside_the_app(): void
    {
        $this->owner->notify(new GroupNotice('Secret', 'x', '/groups'));
        $mine = $this->owner->notifications()->firstOrFail();

        $this->actingAs($this->alice)->get(route('notifications.open', $mine->id))->assertNotFound();
        $this->assertNull($mine->fresh()->read_at);

        $this->bob->notify(new GroupNotice('Evil', 'x', 'https://evil.example/phish'));
        $this->actingAs($this->bob)->get(route('notifications.open', $this->bob->notifications()->firstOrFail()->id))
            ->assertRedirect(route('groups.index'));
    }

    public function test_the_add_expense_button_floats_on_the_group_page(): void
    {
        $this->actingAs($this->alice)->get(route('groups.show', $this->group))
            ->assertSee('class="fab d-print-none"', false)
            ->assertSee('data-label="Add expense"', false);
    }
}
