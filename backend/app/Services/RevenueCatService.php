<?php

namespace App\Services;

use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionStore;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RevenueCatService
{
    /**
     * Fetch subscriber data from RevenueCat REST API v1.
     * Used to verify local subscription state matches RevenueCat's truth.
     *
     * @param  string  $appUserId  The RevenueCat app_user_id
     * @return array|null Subscriber data or null on failure
     */
    public function getSubscriber(string $appUserId): ?array
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer '.config('revenuecat.api_key'),
                'Content-Type' => 'application/json',
            ])
                ->timeout(10)
                ->connectTimeout(5)
                ->retry([100, 500, 1000], function (\Exception $exception) {
                    return $exception instanceof ConnectionException
                        || ($exception instanceof RequestException
                            && $exception->response->serverError());
                }, throw: false)
                ->get(config('revenuecat.api_base_url').'/subscribers/'.urlencode($appUserId));

            if ($response->failed()) {
                Log::warning('RevenueCat API call failed', [
                    'app_user_id' => $appUserId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            return $response->json('subscriber');
        } catch (\Exception $e) {
            Log::warning('RevenueCat API call exception', [
                'app_user_id' => $appUserId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Verify and sync local subscription state with RevenueCat's truth.
     * Called after every webhook event is processed (D-07).
     *
     * @param  User  $user  The user whose subscription to verify
     */
    public function verifyAndSyncSubscription(User $user): void
    {
        // Defense-in-depth: fall back to string user ID for users created before SC-1 fix
        $appUserId = $user->revenuecat_id ?? (string) $user->id;
        if (! $appUserId) {
            return;
        }

        $subscriber = $this->getSubscriber($appUserId);
        if (! $subscriber) {
            return;
        }

        // Extract active entitlements from RC response
        $activeEntitlements = [];
        foreach ($subscriber['entitlements'] ?? [] as $entitlementId => $entitlement) {
            if (isset($entitlement['expires_date'])) {
                $expiresAt = Carbon::parse($entitlement['expires_date']);
                if ($expiresAt->isFuture()) {
                    $activeEntitlements[] = $entitlementId;
                }
            } else {
                // Lifetime entitlement (no expiry)
                $activeEntitlements[] = $entitlementId;
            }
        }

        // Extract active subscriptions from RC response
        foreach ($subscriber['subscriptions'] ?? [] as $productId => $rcSub) {
            $expiresDate = isset($rcSub['expires_date'])
                ? Carbon::parse($rcSub['expires_date'])
                : null;

            $status = $this->resolveStatus($rcSub, $expiresDate);

            $user->subscriptions()->updateOrCreate(
                ['original_transaction_id' => $rcSub['original_purchase_date'] ?? $productId],
                [
                    'revenuecat_product_id' => $productId,
                    'entitlement_ids' => $activeEntitlements,
                    'store' => $rcSub['store'] ?? SubscriptionStore::RcBilling->value,
                    'status' => $status->value,
                    'period_type' => isset($rcSub['period_type']) ? strtolower($rcSub['period_type']) : null,
                    'purchased_at' => isset($rcSub['purchase_date'])
                        ? Carbon::parse($rcSub['purchase_date'])
                        : null,
                    'expires_at' => $expiresDate,
                    'cancel_reason' => isset($rcSub['unsubscribe_detected_at']) && $rcSub['unsubscribe_detected_at'] ? 'user_cancelled' : null,
                ]
            );
        }

        // If RC has no active subscriptions, mark all local ones expired
        if (empty($subscriber['subscriptions']) && empty($activeEntitlements)) {
            $user->subscriptions()
                ->whereIn('status', [
                    SubscriptionStatus::Active->value,
                    SubscriptionStatus::BillingRetry->value,
                    SubscriptionStatus::GracePeriod->value,
                ])
                ->update(['status' => SubscriptionStatus::Expired->value]);
        }
    }

    /**
     * Resolve subscription status from RC subscription data.
     */
    private function resolveStatus(array $rcSub, ?Carbon $expiresDate): SubscriptionStatus
    {
        if (isset($rcSub['billing_issues_detected_at']) && $rcSub['billing_issues_detected_at']) {
            return SubscriptionStatus::BillingRetry;
        }

        if (isset($rcSub['grace_period_expires_date']) && $rcSub['grace_period_expires_date']) {
            $gracePeriodExpires = Carbon::parse($rcSub['grace_period_expires_date']);
            if ($gracePeriodExpires->isFuture()) {
                return SubscriptionStatus::GracePeriod;
            }
        }

        if ($expiresDate && $expiresDate->isPast()) {
            return SubscriptionStatus::Expired;
        }

        return SubscriptionStatus::Active;
    }
}
