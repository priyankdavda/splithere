<?php

namespace App\Models;

use Database\Factories\MemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    /** @use HasFactory<MemberFactory> */
    use HasFactory;

    protected $fillable = ['name', 'user_id'];

    public function expenseGroup(): BelongsTo
    {
        return $this->belongsTo(ExpenseGroup::class, 'expense_group_id');
    }

    public function paidExpenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'paid_by_member_id');
    }

    public function expensePayments(): HasMany
    {
        return $this->hasMany(ExpensePayer::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(ExpenseShare::class);
    }

    public function sentSettlements(): HasMany
    {
        return $this->hasMany(Settlement::class, 'from_member_id');
    }

    public function receivedSettlements(): HasMany
    {
        return $this->hasMany(Settlement::class, 'to_member_id');
    }

    /**
     * A member who appears in any expense or settlement cannot be removed without breaking the history.
     */
    public function hasTransactions(): bool
    {
        return $this->paidExpenses()->exists()
            || $this->expensePayments()->exists()
            || $this->shares()->exists()
            || $this->sentSettlements()->exists()
            || $this->receivedSettlements()->exists();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
