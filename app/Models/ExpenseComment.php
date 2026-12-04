<?php

namespace App\Models;

use Database\Factories\ExpenseCommentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ExpenseComment extends Model
{
    /** @use HasFactory<ExpenseCommentFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = ['user_id', 'body'];

    public function expense(): BelongsTo
    {
        return $this->belongsTo(Expense::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
