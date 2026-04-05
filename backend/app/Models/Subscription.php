<?php

namespace App\Models;

use App\Enums\SubscriptionPeriod;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'revenuecat_product_id',
        'entitlement_ids',
        'store',
        'status',
        'period_type',
        'purchased_at',
        'expires_at',
        'cancel_reason',
        'original_transaction_id',
    ];

    protected $attributes = [
        'entitlement_ids' => '[]',
        'status' => 'unknown',
    ];

    protected function casts(): array
    {
        return [
            'entitlement_ids' => 'array',
            'purchased_at' => 'datetime',
            'expires_at' => 'datetime',
            'status' => SubscriptionStatus::class,
            'store' => SubscriptionStore::class,
            'period_type' => SubscriptionPeriod::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status?->isActive() ?? false;
    }

    public function isTrial(): bool
    {
        return $this->period_type === SubscriptionPeriod::Trial;
    }

    public function hasEntitlement(string $entitlementId): bool
    {
        return in_array($entitlementId, $this->entitlement_ids ?? []);
    }
}
