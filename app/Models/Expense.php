<?php

namespace App\Models;

use App\Models\Concerns\HasCreator;
use Carbon\CarbonInterface;
use Database\Factories\ExpenseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Expense extends Model
{
    /** @use HasFactory<ExpenseFactory> */
    use HasCreator, HasFactory, SoftDeletes;

    public const REPEAT_WEEKLY = 'weekly';

    public const REPEAT_MONTHLY = 'monthly';

    public const SPLIT_EQUAL = 'equal';

    public const SPLIT_EXACT = 'exact';

    public const SPLIT_PERCENT = 'percent';

    public const SPLIT_SHARES = 'shares';

    protected $fillable = [
        'paid_by_member_id',
        'title',
        'amount',
        'expense_date',
        'category',
        'notes',
        'split_type',
        'created_by',
        'receipt_path',
        'original_amount',
        'original_currency',
        'exchange_rate',
        'recurrence',
        'next_run_on',
        'recurring_source_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'original_amount' => 'decimal:2',
            'exchange_rate' => 'decimal:6',
            'expense_date' => 'date',
            'next_run_on' => 'date',
        ];
    }

    public function expenseGroup(): BelongsTo
    {
        return $this->belongsTo(ExpenseGroup::class, 'expense_group_id');
    }

    public function payer(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'paid_by_member_id');
    }

    /**
     * Who paid and how much. Empty for older expenses, which only have `paid_by_member_id`.
     */
    public function payers(): HasMany
    {
        return $this->hasMany(ExpensePayer::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(ExpenseShare::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ExpenseComment::class)->oldest();
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(self::class, 'recurring_source_id');
    }

    public function isRecurring(): bool
    {
        return $this->recurrence !== null;
    }

    public function isForeignCurrency(): bool
    {
        return $this->original_amount !== null && $this->original_currency !== null;
    }

    /**
     * The date after $from on which a repeating expense should post again.
     */
    public function nextOccurrenceAfter(CarbonInterface $from): CarbonInterface
    {
        return $this->recurrence === self::REPEAT_WEEKLY
            ? $from->copy()->addWeek()
            : $from->copy()->addMonthNoOverflow();
    }

    /**
     * What this member put in for the expense.
     */
    public function paidBy(int $memberId): float
    {
        if ($this->payers->isEmpty()) {
            return $this->paid_by_member_id === $memberId ? (float) $this->amount : 0.0;
        }

        return (float) $this->payers->where('member_id', $memberId)->sum('amount');
    }

    public function hasSeveralPayers(): bool
    {
        return $this->payers->count() > 1;
    }

    /**
     * "Alice", or "Alice and Bob" when several people paid.
     */
    public function payersLabel(): string
    {
        $names = $this->payers->isEmpty()
            ? [$this->payer->name]
            : $this->payers->map(fn (ExpensePayer $payer): string => $payer->member->name)->all();

        return count($names) > 1
            ? implode(', ', array_slice($names, 0, -1)).' and '.end($names)
            : $names[0];
    }
}
