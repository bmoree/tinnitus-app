<?php

namespace App\Jobs;

use App\Enums\SubscriptionPeriod;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionStore;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WebhookEvent;
use App\Services\RevenueCatService;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessRevenueCatWebhook implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    public $backoff = [1, 5, 10];

    public $timeout = 30;

    public function __construct(
        private readonly int $webhookEventId
    ) {
        $this->onQueue('webhooks');
    }

    public function uniqueId(): string
    {
        return (string) $this->webhookEventId;
    }

    public function handle(RevenueCatService $revenueCatService): void
    {
        $event = WebhookEvent::find($this->webhookEventId);

        if (! $event || $event->isProcessed()) {
            return;
        }

        $payload = $event->payload;
        $appUserId = $event->app_user_id;
        $eventType = $event->event_type;

        // Find or resolve user by RC app_user_id
        $user = User::where('revenuecat_id', $appUserId)->first();

        if (! $user) {
            Log::warning('ProcessRevenueCatWebhook: No user found for app_user_id', [
                'app_user_id' => $appUserId,
                'event_type' => $eventType,
                'event_id' => $event->event_id,
            ]);
            $event->update(['processed_at' => now()]);

            return;
        }

        DB::transaction(function () use ($user, $payload, $eventType, $event) {
            $eventData = $payload['event'] ?? $payload;

            match ($eventType) {
                'INITIAL_PURCHASE' => $this->handleInitialPurchase($user, $eventData),
                'RENEWAL' => $this->handleRenewal($user, $eventData),
                'CANCELLATION' => $this->handleCancellation($user, $eventData),
                'UNCANCELLATION' => $this->handleUncancellation($user, $eventData),
                'EXPIRATION' => $this->handleExpiration($user, $eventData),
                'BILLING_ISSUE' => $this->handleBillingIssue($user, $eventData),
                'PRODUCT_CHANGE' => $this->handleProductChange($user, $eventData),
                'SUBSCRIPTION_PAUSED' => $this->handleSubscriptionPaused($user, $eventData),
                'SUBSCRIPTION_EXTENDED' => $this->handleSubscriptionExtended($user, $eventData),
                'NON_RENEWING_PURCHASE' => $this->handleNonRenewingPurchase($user, $eventData),
                'TRANSFER' => $this->handleTransfer($user, $eventData),
                'TEMPORARY_ENTITLEMENT_GRANT' => $this->handleTemporaryEntitlementGrant($user, $eventData),
                'REFUND_REVERSED' => $this->handleRefundReversed($user, $eventData),
                'INVOICE_ISSUANCE' => $this->handleInvoiceIssuance($user, $eventData),
                default => Log::info('ProcessRevenueCatWebhook: Unhandled event type', [
                    'event_type' => $eventType,
                ]),
            };

            $event->update(['processed_at' => now()]);
        });

        // Always verify against RC REST API after processing (D-07)
        $revenueCatService->verifyAndSyncSubscription($user);
    }

    private function handleInitialPurchase(User $user, array $data): void
    {
        $user->subscriptions()->updateOrCreate(
            ['original_transaction_id' => $data['original_transaction_id'] ?? null],
            [
                'revenuecat_product_id' => $data['product_id'] ?? '',
                'entitlement_ids' => $this->extractEntitlementIds($data),
                'store' => $data['store'] ?? SubscriptionStore::RcBilling->value,
                'status' => SubscriptionStatus::Active->value,
                'period_type' => isset($data['period_type']) ? strtolower($data['period_type']) : SubscriptionPeriod::Normal->value,
                'purchased_at' => isset($data['purchased_at_ms'])
                    ? Carbon::createFromTimestampMs($data['purchased_at_ms'])
                    : now(),
                'expires_at' => isset($data['expiration_at_ms'])
                    ? Carbon::createFromTimestampMs($data['expiration_at_ms'])
                    : null,
            ]
        );
    }

    private function handleRenewal(User $user, array $data): void
    {
        $sub = $this->findSubscription($user, $data);
        if ($sub) {
            $sub->update([
                'status' => SubscriptionStatus::Active->value,
                'expires_at' => isset($data['expiration_at_ms'])
                    ? Carbon::createFromTimestampMs($data['expiration_at_ms'])
                    : $sub->expires_at,
                'entitlement_ids' => $this->extractEntitlementIds($data),
                'cancel_reason' => null,
            ]);
        }
    }

    private function handleCancellation(User $user, array $data): void
    {
        $sub = $this->findSubscription($user, $data);
        if ($sub) {
            $sub->update([
                'cancel_reason' => $data['cancel_reason'] ?? 'user_cancelled',
            ]);
        }
    }

    private function handleUncancellation(User $user, array $data): void
    {
        $sub = $this->findSubscription($user, $data);
        if ($sub) {
            $sub->update([
                'cancel_reason' => null,
                'status' => SubscriptionStatus::Active->value,
            ]);
        }
    }

    private function handleExpiration(User $user, array $data): void
    {
        $sub = $this->findSubscription($user, $data);
        if ($sub) {
            $sub->update([
                'status' => SubscriptionStatus::Expired->value,
                'expires_at' => isset($data['expiration_at_ms'])
                    ? Carbon::createFromTimestampMs($data['expiration_at_ms'])
                    : now(),
            ]);
        }
    }

    private function handleBillingIssue(User $user, array $data): void
    {
        $sub = $this->findSubscription($user, $data);
        if ($sub) {
            $sub->update([
                'status' => SubscriptionStatus::BillingRetry->value,
            ]);
        }
    }

    private function handleProductChange(User $user, array $data): void
    {
        $sub = $this->findSubscription($user, $data);
        if ($sub) {
            $sub->update([
                'revenuecat_product_id' => $data['new_product_id'] ?? $data['product_id'] ?? $sub->revenuecat_product_id,
                'entitlement_ids' => $this->extractEntitlementIds($data),
                'expires_at' => isset($data['expiration_at_ms'])
                    ? Carbon::createFromTimestampMs($data['expiration_at_ms'])
                    : $sub->expires_at,
            ]);
        }
    }

    private function handleSubscriptionPaused(User $user, array $data): void
    {
        $sub = $this->findSubscription($user, $data);
        if ($sub) {
            $sub->update([
                'status' => SubscriptionStatus::Paused->value,
            ]);
        }
    }

    private function handleSubscriptionExtended(User $user, array $data): void
    {
        $sub = $this->findSubscription($user, $data);
        if ($sub) {
            $sub->update([
                'status' => SubscriptionStatus::Active->value,
                'expires_at' => isset($data['expiration_at_ms'])
                    ? Carbon::createFromTimestampMs($data['expiration_at_ms'])
                    : $sub->expires_at,
            ]);
        }
    }

    private function handleNonRenewingPurchase(User $user, array $data): void
    {
        $user->subscriptions()->updateOrCreate(
            ['original_transaction_id' => $data['original_transaction_id'] ?? null],
            [
                'revenuecat_product_id' => $data['product_id'] ?? '',
                'entitlement_ids' => $this->extractEntitlementIds($data),
                'store' => $data['store'] ?? SubscriptionStore::RcBilling->value,
                'status' => SubscriptionStatus::Active->value,
                'period_type' => SubscriptionPeriod::Normal->value,
                'purchased_at' => isset($data['purchased_at_ms'])
                    ? Carbon::createFromTimestampMs($data['purchased_at_ms'])
                    : now(),
                'expires_at' => isset($data['expiration_at_ms'])
                    ? Carbon::createFromTimestampMs($data['expiration_at_ms'])
                    : null,
            ]
        );
    }

    private function handleTransfer(User $user, array $data): void
    {
        // Transfer events move a subscription from one user to another.
        // The transferred_from and transferred_to fields indicate direction.
        Log::info('ProcessRevenueCatWebhook: Transfer event received', [
            'user_id' => $user->id,
            'data' => $data,
        ]);
    }

    private function handleTemporaryEntitlementGrant(User $user, array $data): void
    {
        $user->subscriptions()->updateOrCreate(
            ['original_transaction_id' => 'temp_grant_'.($data['product_id'] ?? 'unknown')],
            [
                'revenuecat_product_id' => $data['product_id'] ?? 'temporary_grant',
                'entitlement_ids' => $this->extractEntitlementIds($data),
                'store' => $data['store'] ?? SubscriptionStore::RcBilling->value,
                'status' => SubscriptionStatus::Active->value,
                'period_type' => SubscriptionPeriod::Normal->value,
                'purchased_at' => now(),
                'expires_at' => isset($data['expiration_at_ms'])
                    ? Carbon::createFromTimestampMs($data['expiration_at_ms'])
                    : null,
            ]
        );
    }

    private function handleRefundReversed(User $user, array $data): void
    {
        // Refund was reversed — re-activate the subscription
        $sub = $this->findSubscription($user, $data);
        if ($sub) {
            $sub->update([
                'status' => SubscriptionStatus::Active->value,
            ]);
        }
    }

    private function handleInvoiceIssuance(User $user, array $data): void
    {
        // Invoice issued — informational only, no state change needed
        Log::info('ProcessRevenueCatWebhook: Invoice issued', [
            'user_id' => $user->id,
            'product_id' => $data['product_id'] ?? null,
        ]);
    }

    /**
     * Find the user's subscription by original_transaction_id from the event data.
     */
    private function findSubscription(User $user, array $data): ?Subscription
    {
        $transactionId = $data['original_transaction_id'] ?? null;

        if ($transactionId) {
            return $user->subscriptions()
                ->where('original_transaction_id', $transactionId)
                ->first();
        }

        // Fallback: find by product_id
        $productId = $data['product_id'] ?? null;
        if ($productId) {
            return $user->subscriptions()
                ->where('revenuecat_product_id', $productId)
                ->latest()
                ->first();
        }

        // Last resort: latest subscription
        return $user->subscriptions()->latest()->first();
    }

    /**
     * Extract entitlement IDs from webhook event data.
     */
    private function extractEntitlementIds(array $data): array
    {
        if (isset($data['entitlement_ids']) && is_array($data['entitlement_ids'])) {
            return $data['entitlement_ids'];
        }

        if (isset($data['entitlement_id'])) {
            return [$data['entitlement_id']];
        }

        return [];
    }

    public function failed(?\Throwable $exception): void
    {
        Log::error('ProcessRevenueCatWebhook failed', [
            'webhook_event_id' => $this->webhookEventId,
            'error' => $exception?->getMessage(),
        ]);
    }
}
