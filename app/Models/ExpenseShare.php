<?php

namespace App\Models;

use Database\Factories\ExpenseShareFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpenseShare extends Model
{
    /** @use HasFactory<ExpenseShareFactory> */
    use HasFactory;

    protected $fillable = ['member_id', 'amount', 'weight'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'weight' => 'decimal:2',
        ];
    }

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
