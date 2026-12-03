<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Who actually paid for an expense, and how much each. Older expenses have no rows here;
        // for those, `expenses.paid_by_member_id` is the single payer.
        Schema::create('expense_payers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->unique(['expense_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_payers');
    }
};
