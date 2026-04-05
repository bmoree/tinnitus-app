<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('paid_mode')->default(false);
            $table->string('support_email')->nullable()->default('support@example.com');
            $table->string('tos_url')->nullable()->default('https://example.com/terms');
            $table->string('privacy_url')->nullable()->default('https://example.com/privacy');
            $table->string('tos_version')->nullable()->default('1.0');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('app_settings');
    }
};
