<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_groups', function (Blueprint $table) {
            // Secret part of the invite link. Null means the link is switched off.
            $table->string('invite_token', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('expense_groups', function (Blueprint $table) {
            $table->dropUnique(['invite_token']);
            $table->dropColumn('invite_token');
        });
    }
};
