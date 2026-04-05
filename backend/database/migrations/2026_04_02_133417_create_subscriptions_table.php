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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('revenuecat_product_id');
            $table->json('entitlement_ids')->default('[]');
            $table->string('store'); // APP_STORE, PLAY_STORE, RC_BILLING, STRIPE
            $table->string('status'); // active, expired, in_billing_retry_period, in_grace_period, paused, unknown
            $table->string('period_type')->nullable(); // trial, normal, intro
            $table->timestamp('purchased_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->string('cancel_reason')->nullable();
            $table->string('original_transaction_id')->nullable()->index();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
