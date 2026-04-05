<?php

namespace App\Enums;

enum SubscriptionStore: string
{
    case AppStore = 'APP_STORE';
    case PlayStore = 'PLAY_STORE';
    case RcBilling = 'RC_BILLING';
    case Stripe = 'STRIPE';

    /**
     * Returns a human-readable label for the store.
     */
    public function label(): string
    {
        return match ($this) {
            SubscriptionStore::AppStore => 'App Store',
            SubscriptionStore::PlayStore => 'Play Store',
            SubscriptionStore::RcBilling => 'RC Billing',
            SubscriptionStore::Stripe => 'Stripe',
        };
    }
}
