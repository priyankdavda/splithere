<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('paid_by_member_id')->constrained('members');
            $table->string('title');
            $table->decimal('amount', 12, 2);
            $table->date('expense_date');
            $table->string('category')->nullable();
            $table->text('notes')->nullable();
            $table->string('split_type', 16)->default('equal');
            $table->timestamps();

            $table->index(['expense_group_id', 'expense_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
