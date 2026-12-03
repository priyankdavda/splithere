<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\ExpenseComment;
use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReceiptAndCommentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $alice;

    private User $outsider;

    private ExpenseGroup $group;

    private Member $aliceMember;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');

        $this->owner = User::factory()->create();
        $this->alice = User::factory()->create();
        $this->outsider = User::factory()->create();
        $this->group = ExpenseGroup::factory()->ownedBy($this->owner)->sharedWith($this->alice)->create();
        $this->aliceMember = Member::factory()->for($this->group)->create(['name' => 'Alice', 'user_id' => $this->alice->id]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $extra = []): array
    {
        return array_merge([
            'title' => 'Hotel',
            'amount' => '900',
            'paid_by_member_id' => $this->aliceMember->id,
            'expense_date' => '2026-12-01',
            'split_type' => 'equal',
            'participants' => [$this->aliceMember->id],
        ], $extra);
    }

    private function expenseWithReceipt(): Expense
    {
        $this->actingAs($this->alice)->post(route('groups.expenses.store', $this->group), $this->payload([
            'receipt' => UploadedFile::fake()->image('bill.jpg'),
        ]))->assertSessionHasNoErrors();

        return Expense::firstOrFail();
    }

    public function test_a_receipt_can_be_attached_and_is_only_served_to_group_members(): void
    {
        $expense = $this->expenseWithReceipt();

        $this->assertNotNull($expense->receipt_path);
        Storage::disk('local')->assertExists($expense->receipt_path);

        $this->get(route('groups.expenses.receipt', [$this->group, $expense]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('groups.expenses.show', [$this->group, $expense]))->assertOk()->assertSee('Receipt');

        $this->actingAs($this->outsider)->get(route('groups.expenses.receipt', [$this->group, $expense]))->assertForbidden();
    }

    public function test_unsafe_or_oversized_receipts_are_rejected(): void
    {
        $this->actingAs($this->alice);

        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'receipt' => UploadedFile::fake()->create('run.exe', 10, 'application/x-msdownload'),
        ]))->assertSessionHasErrors('receipt');

        $this->post(route('groups.expenses.store', $this->group), $this->payload([
            'receipt' => UploadedFile::fake()->create('huge.pdf', 6000, 'application/pdf'),
        ]))->assertSessionHasErrors('receipt');

        $this->assertDatabaseCount('expenses', 0);
    }

    public function test_replacing_removing_and_deleting_clean_up_the_stored_file(): void
    {
        $expense = $this->expenseWithReceipt();
        $first = $expense->receipt_path;

        $this->put(route('groups.expenses.update', [$this->group, $expense]), $this->payload([
            'receipt' => UploadedFile::fake()->image('new.png'),
        ]))->assertSessionHasNoErrors();

        $second = $expense->fresh()->receipt_path;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);

        $this->put(route('groups.expenses.update', [$this->group, $expense]), $this->payload(['remove_receipt' => '1']))->assertSessionHasNoErrors();
        $this->assertNull($expense->fresh()->receipt_path);
        Storage::disk('local')->assertMissing($second);
    }

    public function test_deleting_an_expense_removes_its_receipt_file(): void
    {
        $expense = $this->expenseWithReceipt();
        $path = $expense->receipt_path;

        $this->delete(route('groups.expenses.destroy', [$this->group, $expense]));

        Storage::disk('local')->assertMissing($path);
    }

    public function test_an_expense_without_a_receipt_returns_404_for_the_receipt_url(): void
    {
        $expense = Expense::factory()->for($this->group)->create(['paid_by_member_id' => $this->aliceMember->id]);

        $this->actingAs($this->alice)->get(route('groups.expenses.receipt', [$this->group, $expense]))->assertNotFound();
    }

    public function test_members_can_comment_on_an_expense(): void
    {
        $expense = Expense::factory()->for($this->group)->create(['paid_by_member_id' => $this->aliceMember->id]);

        $this->actingAs($this->owner)->post(route('groups.expenses.comments.store', [$this->group, $expense]), ['body' => 'Was this the sea-view room?'])
            ->assertRedirect(route('groups.expenses.show', [$this->group, $expense]));

        $this->assertDatabaseHas('expense_comments', ['expense_id' => $expense->id, 'user_id' => $this->owner->id]);

        $this->actingAs($this->alice)->get(route('groups.expenses.show', [$this->group, $expense]))
            ->assertOk()->assertSee('Was this the sea-view room?')->assertSee('Comments (1)');

        $this->get(route('groups.show', $this->group))->assertSee('1 comment');
    }

    public function test_empty_comments_and_outsiders_are_refused(): void
    {
        $expense = Expense::factory()->for($this->group)->create(['paid_by_member_id' => $this->aliceMember->id]);

        $this->actingAs($this->alice)->post(route('groups.expenses.comments.store', [$this->group, $expense]), ['body' => ''])
            ->assertSessionHasErrors('body');

        $this->actingAs($this->outsider)->post(route('groups.expenses.comments.store', [$this->group, $expense]), ['body' => 'hi'])
            ->assertForbidden();
        $this->get(route('groups.expenses.show', [$this->group, $expense]))->assertForbidden();
        $this->assertDatabaseCount('expense_comments', 0);
    }

    public function test_comments_can_be_deleted_by_their_author_or_the_owner_only(): void
    {
        $expense = Expense::factory()->for($this->group)->create(['paid_by_member_id' => $this->aliceMember->id]);
        $other = User::factory()->create();
        $this->group->users()->attach($other->id, ['role' => 'member']);
        $comment = ExpenseComment::factory()->create(['expense_id' => $expense->id, 'user_id' => $this->alice->id]);

        $this->actingAs($other)->delete(route('groups.expenses.comments.destroy', [$this->group, $expense, $comment]))->assertForbidden();
        $this->assertModelExists($comment);

        $this->actingAs($this->alice)->delete(route('groups.expenses.comments.destroy', [$this->group, $expense, $comment]))->assertRedirect();
        $this->assertModelMissing($comment);

        $second = ExpenseComment::factory()->create(['expense_id' => $expense->id, 'user_id' => $this->alice->id]);
        $this->actingAs($this->owner)->delete(route('groups.expenses.comments.destroy', [$this->group, $expense, $second]))->assertRedirect();
        $this->assertModelMissing($second);
    }

    public function test_comment_text_is_escaped(): void
    {
        $expense = Expense::factory()->for($this->group)->create(['paid_by_member_id' => $this->aliceMember->id]);
        ExpenseComment::factory()->create(['expense_id' => $expense->id, 'user_id' => $this->alice->id, 'body' => '<script>alert(1)</script>']);

        $this->actingAs($this->alice)->get(route('groups.expenses.show', [$this->group, $expense]))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }
}
