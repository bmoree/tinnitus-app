<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * PostgreSQL does not automatically index foreign key columns.
     * These indexes improve query performance for user-scoped lookups.
     */
    public function up(): void
    {
        Schema::table('generations', function (Blueprint $table) {
            $table->index('user_id');
        });

        Schema::table('device_tokens', function (Blueprint $table) {
            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('generations', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });

        Schema::table('device_tokens', function (Blueprint $table) {
            $table->dropIndex(['user_id']);
        });
    }
};
