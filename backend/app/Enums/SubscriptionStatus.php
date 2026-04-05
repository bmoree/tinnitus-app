<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case BillingRetry = 'in_billing_retry_period';
    case GracePeriod = 'in_grace_period';
    case Paused = 'paused';
    case Unknown = 'unknown';

    /**
     * Returns a human-readable label for the status.
     */
    public function label(): string
    {
        return match ($this) {
            SubscriptionStatus::Active => 'Active',
            SubscriptionStatus::Expired => 'Expired',
            SubscriptionStatus::BillingRetry => 'Billing Retry',
            SubscriptionStatus::GracePeriod => 'Grace Period',
            SubscriptionStatus::Paused => 'Paused',
            SubscriptionStatus::Unknown => 'Unknown',
        };
    }

    /**
     * Returns whether this status represents an active/accessible subscription.
     */
    public function isActive(): bool
    {
        return in_array($this, [
            SubscriptionStatus::Active,
            SubscriptionStatus::BillingRetry,
            SubscriptionStatus::GracePeriod,
        ]);
    }
}
