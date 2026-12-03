<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_shares', function (Blueprint $table) {
            // The percentage or number of shares the user entered, for percentage and shares splits.
            $table->decimal('weight', 8, 2)->nullable()->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('expense_shares', function (Blueprint $table) {
            $table->dropColumn('weight');
        });
    }
};
