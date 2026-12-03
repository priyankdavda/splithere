<?php

namespace Tests\Unit;

use App\Services\ExpenseSplitter;
use PHPUnit\Framework\TestCase;

class ExpenseSplitterTest extends TestCase
{
    public function test_it_converts_amounts_to_cents_without_float_drift(): void
    {
        $this->assertSame(1999, ExpenseSplitter::toCents('19.99'));
        $this->assertSame(1999, ExpenseSplitter::toCents(19.99));
        $this->assertSame(29, ExpenseSplitter::toCents(0.29));
        $this->assertSame(0, ExpenseSplitter::toCents(0));
    }

    public function test_it_formats_cents_as_a_decimal_string(): void
    {
        $this->assertSame('19.99', ExpenseSplitter::fromCents(1999));
        $this->assertSame('1234567.05', ExpenseSplitter::fromCents(123456705));
        $this->assertSame('0.00', ExpenseSplitter::fromCents(0));
    }

    public function test_it_splits_evenly_when_divisible(): void
    {
        $this->assertSame([1 => 3000, 2 => 3000, 3 => 3000], (new ExpenseSplitter)->splitEqually(9000, [1, 2, 3]));
    }

    public function test_it_hands_out_leftover_cents_one_by_one(): void
    {
        $shares = (new ExpenseSplitter)->splitEqually(10000, [1, 2, 3]);

        $this->assertSame([1 => 3334, 2 => 3333, 3 => 3333], $shares);
        $this->assertSame(10000, array_sum($shares));
    }

    public function test_it_always_adds_up_to_the_total(): void
    {
        foreach ([1, 2, 7, 99, 10001] as $total) {
            foreach ([1, 2, 3, 4, 7] as $people) {
                $shares = (new ExpenseSplitter)->splitEqually($total, range(1, $people));

                $this->assertSame($total, array_sum($shares), "total $total between $people");
            }
        }
    }

    public function test_it_ignores_duplicate_ids_and_handles_nobody(): void
    {
        $this->assertSame([5 => 100], (new ExpenseSplitter)->splitEqually(100, [5, 5]));
        $this->assertSame([], (new ExpenseSplitter)->splitEqually(100, []));
    }

    public function test_weighted_split_follows_the_proportions(): void
    {
        $this->assertSame([1 => 5000, 2 => 3000, 3 => 2000], (new ExpenseSplitter)->splitByWeights(10000, [1 => 5000, 2 => 3000, 3 => 2000]));
        $this->assertSame([1 => 6000, 2 => 3000], (new ExpenseSplitter)->splitByWeights(9000, [1 => 200, 2 => 100]));
    }

    public function test_weighted_split_gives_leftover_cents_to_the_largest_remainders(): void
    {
        $shares = (new ExpenseSplitter)->splitByWeights(10000, [1 => 100, 2 => 100, 3 => 100]);

        $this->assertSame(10000, array_sum($shares));
        $this->assertSame([3334, 3333, 3333], array_values($shares));
    }

    public function test_weighted_split_always_adds_up_to_the_total(): void
    {
        foreach ([1, 7, 100, 9999, 123457] as $total) {
            foreach ([[1, 1, 1], [3333, 3333, 3334], [100, 250, 50], [1, 2, 3, 4, 5]] as $weights) {
                $shares = (new ExpenseSplitter)->splitByWeights($total, array_combine(range(1, count($weights)), $weights));

                $this->assertSame($total, array_sum($shares), "total $total weights ".implode(',', $weights));
            }
        }
    }

    public function test_weighted_split_ignores_zero_weights_and_handles_no_weights(): void
    {
        $this->assertSame([2 => 500], (new ExpenseSplitter)->splitByWeights(500, [1 => 0, 2 => 100]));
        $this->assertSame([], (new ExpenseSplitter)->splitByWeights(500, [1 => 0]));
        $this->assertSame([], (new ExpenseSplitter)->splitByWeights(500, []));
    }
}
