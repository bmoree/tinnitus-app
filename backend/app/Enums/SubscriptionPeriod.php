<?php

namespace App\Enums;

enum SubscriptionPeriod: string
{
    case Trial = 'trial';
    case Normal = 'normal';
    case Intro = 'intro';

    /**
     * Returns a human-readable label for the period type.
     */
    public function label(): string
    {
        return match ($this) {
            SubscriptionPeriod::Trial => 'Trial',
            SubscriptionPeriod::Normal => 'Normal',
            SubscriptionPeriod::Intro => 'Introductory',
        };
    }
}
