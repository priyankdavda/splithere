<?php

namespace App\Services;

use App\Models\ExpenseGroup;
use App\Models\ExpensePayer;
use App\Models\ExpenseShare;
use App\Models\Member;
use Illuminate\Support\Collection;

class GroupBalances
{
    public function __construct(private ExpenseGroup $group) {}

    /**
     * Per-member totals. A positive balance means the member should get money back,
     * a negative balance means the member still owes money.
     *
     * @return Collection<int, array{member: Member, paid: float, owed: float, sent: float, received: float, balance: float}>
     */
    public function forMembers(): Collection
    {
        // Several people can pay for one expense. Older expenses have no payer rows and use `paid_by_member_id`.
        $paid = $this->paidTotals();

        $owed = ExpenseShare::query()
            ->whereIn('expense_id', $this->group->expenses()->select('id'))
            ->selectRaw('member_id, SUM(amount) as total')
            ->groupBy('member_id')
            ->pluck('total', 'member_id');

        $sent = $this->group->settlements()
            ->selectRaw('from_member_id as member_id, SUM(amount) as total')
            ->groupBy('from_member_id')
            ->pluck('total', 'member_id');

        $received = $this->group->settlements()
            ->selectRaw('to_member_id as member_id, SUM(amount) as total')
            ->groupBy('to_member_id')
            ->pluck('total', 'member_id');

        return $this->group->members->mapWithKeys(function (Member $member) use ($paid, $owed, $sent, $received) {
            $paidCents = ExpenseSplitter::toCents($paid[$member->id] ?? 0);
            $owedCents = ExpenseSplitter::toCents($owed[$member->id] ?? 0);
            $sentCents = ExpenseSplitter::toCents($sent[$member->id] ?? 0);
            $receivedCents = ExpenseSplitter::toCents($received[$member->id] ?? 0);

            return [$member->id => [
                'member' => $member,
                'paid' => self::amount($paidCents),
                'owed' => self::amount($owedCents),
                'sent' => self::amount($sentCents),
                'received' => self::amount($receivedCents),
                'balance' => self::amount($paidCents - $owedCents + $sentCents - $receivedCents),
            ]];
        });
    }

    /**
     * Total paid per member id, in the group's money.
     *
     * @return Collection<int, string|float>
     */
    private function paidTotals(): Collection
    {
        $fromPayers = ExpensePayer::query()
            ->whereIn('expense_id', $this->group->expenses()->select('id'))
            ->selectRaw('member_id, SUM(amount) as total')
            ->groupBy('member_id')
            ->pluck('total', 'member_id');

        $legacy = $this->group->expenses()
            ->whereDoesntHave('payers')
            ->selectRaw('paid_by_member_id as member_id, SUM(amount) as total')
            ->groupBy('paid_by_member_id')
            ->pluck('total', 'member_id');

        return $fromPayers->keys()->merge($legacy->keys())->unique()->mapWithKeys(fn (int $memberId): array => [
            $memberId => (ExpenseSplitter::toCents($fromPayers[$memberId] ?? 0) + ExpenseSplitter::toCents($legacy[$memberId] ?? 0)) / 100,
        ]);
    }

    /**
     * Like forMembers(), but without people who left the group and never appear in any money: nothing to show for them.
     *
     * @return Collection<int, array{member: Member, paid: float, owed: float, sent: float, received: float, balance: float}>
     */
    public function forDisplay(): Collection
    {
        return $this->forMembers()->reject(
            fn (array $row): bool => $row['member']->user_id === null
                && $row['paid'] == 0 && $row['owed'] == 0 && $row['sent'] == 0 && $row['received'] == 0
        );
    }

    public function totalSpent(): float
    {
        return self::amount(ExpenseSplitter::toCents($this->group->expenses()->sum('amount')));
    }

    /**
     * A short list of payments that settles everyone, matching the biggest debtor with the biggest creditor.
     *
     * @return list<array{from: Member, to: Member, amount: float}>
     */
    public function suggestedSettlements(): array
    {
        $rows = $this->forMembers();

        $creditors = [];
        $debtors = [];

        foreach ($rows as $row) {
            $cents = ExpenseSplitter::toCents($row['balance']);

            if ($cents > 0) {
                $creditors[] = ['member' => $row['member'], 'cents' => $cents];
            } elseif ($cents < 0) {
                $debtors[] = ['member' => $row['member'], 'cents' => -$cents];
            }
        }

        $suggestions = [];

        while ($creditors !== [] && $debtors !== []) {
            usort($creditors, fn (array $a, array $b): int => $b['cents'] <=> $a['cents']);
            usort($debtors, fn (array $a, array $b): int => $b['cents'] <=> $a['cents']);

            $pay = min($creditors[0]['cents'], $debtors[0]['cents']);

            $suggestions[] = [
                'from' => $debtors[0]['member'],
                'to' => $creditors[0]['member'],
                'amount' => self::amount($pay),
            ];

            $creditors[0]['cents'] -= $pay;
            $debtors[0]['cents'] -= $pay;

            if ($creditors[0]['cents'] === 0) {
                array_shift($creditors);
            }

            if ($debtors[0]['cents'] === 0) {
                array_shift($debtors);
            }
        }

        return $suggestions;
    }

    private static function amount(int $cents): float
    {
        return $cents / 100;
    }
}
