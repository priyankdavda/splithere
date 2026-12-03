<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table) {
            // The login account behind this member, if the person has one.
            $table->foreignId('user_id')->nullable()->after('expense_group_id')->constrained()->nullOnDelete();

            $table->unique(['expense_group_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table) {
            $table->dropUnique(['expense_group_id', 'user_id']);
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
