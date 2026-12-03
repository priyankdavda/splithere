<?php

namespace Database\Seeders;

use App\Models\Expense;
use App\Models\ExpenseGroup;
use App\Models\Member;
use App\Models\User;
use App\Services\ExpenseSplitter;
use Illuminate\Database\Seeder;

class DemoTripSeeder extends Seeder
{
    /**
     * Seed a sample trip so the app can be explored with realistic data.
     */
    public function run(): void
    {
        // The first existing account owns the demo group; on a fresh install, create a demo login.
        $owner = User::query()->orderBy('id')->first()
            ?? User::factory()->create(['name' => 'Demo User', 'email' => 'demo@example.com']);

        $group = ExpenseGroup::create([
            'name' => 'Goa Trip (demo)',
            'description' => 'Sample data: 4 friends, 3 days.',
            'currency' => '₹',
        ]);
        $group->users()->attach($owner->id, ['role' => ExpenseGroup::ROLE_OWNER]);
        $group->logActivity('group.created', "Group \"{$group->name}\" was created.");

        // Every person in a group has a login: the owner plus three demo accounts (password: "password").
        $members = collect(['Priyank' => $owner])
            ->merge(collect(['Rahul', 'Amit', 'Neha'])->mapWithKeys(fn (string $name): array => [
                $name => User::firstOrCreate(
                    ['email' => strtolower($name).'.demo@example.com'],
                    ['name' => $name, 'password' => 'password'],
                ),
            ]))
            ->map(function (User $user, string $label) use ($group, $owner) {
                if ($user->isNot($owner)) {
                    $group->users()->attach($user->id, ['role' => ExpenseGroup::ROLE_MEMBER]);
                }

                $group->logActivity('member.added', "{$label} joined the group.");

                return $group->members()->create(['name' => $label, 'user_id' => $user->id]);
            });

        $splitter = new ExpenseSplitter;

        $expenses = [
            ['Hotel (2 nights)', 12000, 'Priyank', 'Stay', '-3 days'],
            ['Cab from airport', 1800, 'Rahul', 'Travel', '-3 days'],
            ['Dinner at beach shack', 3250.50, 'Amit', 'Food', '-2 days'],
            ['Scooter rent', 2400, 'Neha', 'Travel', '-2 days'],
            ['Water sports', 4000, 'Priyank', 'Tickets', '-1 day'],
        ];

        foreach ($expenses as [$title, $amount, $payer, $category, $when]) {
            $expense = $group->expenses()->create([
                'paid_by_member_id' => $members[$payer]->id,
                'title' => $title,
                'amount' => $amount,
                'expense_date' => now()->modify($when)->toDateString(),
                'category' => $category,
                'split_type' => Expense::SPLIT_EQUAL,
            ]);

            $shares = $splitter->splitEqually(ExpenseSplitter::toCents($amount), $members->pluck('id')->all());

            foreach ($shares as $memberId => $cents) {
                $expense->shares()->create(['member_id' => $memberId, 'amount' => ExpenseSplitter::fromCents($cents)]);
            }

            $group->logActivity('expense.created', "{$payer} paid {$group->formatMoney($amount)} for \"{$title}\".");
        }

        $this->weightedExpense($group, $members['Rahul'], 'Beach villa (by shares: couple = 2)', 6000, 'Stay', Expense::SPLIT_SHARES, [
            'Priyank' => 2, 'Rahul' => 1, 'Amit' => 1, 'Neha' => 2,
        ]);
        $this->weightedExpense($group, $members['Neha'], 'Spa day (by percentage)', 5000, 'Other', Expense::SPLIT_PERCENT, [
            'Neha' => 40, 'Priyank' => 30, 'Amit' => 30,
        ]);

        $group->settlements()->create([
            'from_member_id' => $members['Amit']->id,
            'to_member_id' => $members['Priyank']->id,
            'amount' => '1500.00',
            'settled_on' => now()->toDateString(),
            'note' => 'UPI',
        ]);
        $group->logActivity('settlement.created', "Amit paid {$group->formatMoney(1500)} to Priyank.");
    }

    /**
     * @param  array<string, int>  $weights  Member name => percentage or share count.
     */
    private function weightedExpense(ExpenseGroup $group, Member $payer, string $title, int $amount, string $category, string $splitType, array $weights): void
    {
        $expense = $group->expenses()->create([
            'paid_by_member_id' => $payer->id,
            'title' => $title,
            'amount' => $amount,
            'expense_date' => now()->toDateString(),
            'category' => $category,
            'split_type' => $splitType,
        ]);

        $byId = [];
        foreach ($weights as $name => $weight) {
            $byId[$group->members->firstWhere('name', $name)->id] = $weight * 100;
        }

        foreach ((new ExpenseSplitter)->splitByWeights(ExpenseSplitter::toCents($amount), $byId) as $memberId => $cents) {
            $expense->shares()->create([
                'member_id' => $memberId,
                'amount' => ExpenseSplitter::fromCents($cents),
                'weight' => ExpenseSplitter::fromCents($byId[$memberId]),
            ]);
        }

        $group->logActivity('expense.created', "{$payer->name} paid {$group->formatMoney($amount)} for \"{$title}\".");
    }
}
