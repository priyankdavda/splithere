<?php

namespace App\Services;

class ExpenseSplitter
{
    /**
     * Convert a money amount to whole minor units (paise/cents) to avoid floating point drift.
     */
    public static function toCents(float|int|string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    /**
     * Format minor units as a plain decimal string suitable for a decimal column, e.g. "1234.50".
     */
    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * Split a total evenly between members; leftover cents go one each to the first members.
     *
     * @param  list<int>  $memberIds
     * @return array<int, int> Member id => share in cents.
     */
    public function splitEqually(int $totalCents, array $memberIds): array
    {
        $memberIds = array_values(array_unique($memberIds));
        $count = count($memberIds);

        if ($count === 0) {
            return [];
        }

        $base = intdiv($totalCents, $count);
        $remainder = $totalCents - ($base * $count);
        $shares = [];

        foreach ($memberIds as $index => $memberId) {
            $shares[$memberId] = $base + ($index < $remainder ? 1 : 0);
        }

        return $shares;
    }

    /**
     * Split a total in proportion to weights (percentages or share counts) using the
     * largest-remainder method, so the shares always add up to exactly the total.
     *
     * @param  array<int, int>  $weights  Member id => weight; members with a weight of zero get nothing.
     * @return array<int, int> Member id => share in cents.
     */
    public function splitByWeights(int $totalCents, array $weights): array
    {
        $weights = array_filter($weights, fn (int $weight): bool => $weight > 0);
        $weightSum = array_sum($weights);

        if ($weightSum === 0) {
            return [];
        }

        $shares = [];
        $remainders = [];

        foreach ($weights as $memberId => $weight) {
            $numerator = $totalCents * $weight;
            $shares[$memberId] = intdiv($numerator, $weightSum);
            $remainders[$memberId] = $numerator % $weightSum;
        }

        $centsLeft = $totalCents - array_sum($shares);
        $byRemainder = array_keys($weights);
        usort($byRemainder, fn (int $a, int $b): int => $remainders[$b] <=> $remainders[$a]);

        foreach (array_slice($byRemainder, 0, $centsLeft) as $memberId) {
            $shares[$memberId]++;
        }

        return $shares;
    }
}
