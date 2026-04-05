<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds superadmin, subscription override, and ban columns to the users table.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_superadmin')->default(false)->after('remember_token');
            $table->string('subscription_override')->nullable()->after('is_superadmin');
            // subscription_override values: null (no override), 'grant', 'revoke'
            $table->timestamp('banned_at')->nullable()->after('subscription_override');
            $table->text('ban_reason')->nullable()->after('banned_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_superadmin', 'subscription_override', 'banned_at', 'ban_reason']);
        });
    }
};
