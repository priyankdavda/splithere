<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            // Receipt photo or PDF, stored on the private disk.
            $table->string('receipt_path')->nullable();

            // Set when the bill was paid in another currency; `amount` is always in the group's currency.
            $table->decimal('original_amount', 12, 2)->nullable();
            $table->string('original_currency', 8)->nullable();
            $table->decimal('exchange_rate', 14, 6)->nullable();

            // A repeating expense posts a copy of itself on `next_run_on`, then moves that date forward.
            $table->string('recurrence', 16)->nullable();
            $table->date('next_run_on')->nullable()->index();
            $table->foreignId('recurring_source_id')->nullable()->constrained('expenses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recurring_source_id');
            $table->dropIndex(['next_run_on']);
            $table->dropColumn([
                'receipt_path', 'original_amount', 'original_currency', 'exchange_rate', 'recurrence', 'next_run_on',
            ]);
        });
    }
};
