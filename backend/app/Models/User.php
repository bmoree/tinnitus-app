<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Lab404\Impersonate\Models\Impersonate;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Impersonate, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'pending_email',
        'password',
        'revenuecat_id',
        'accepted_tos_at',
        'accepted_tos_version',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var list<string>
     */
    protected $appends = ['has_pending_email'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'revenuecat_id',
        'is_superadmin',
        'banned_at',
        'ban_reason',
        'subscription_override',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_superadmin' => 'boolean',
            'banned_at' => 'datetime',
            'accepted_tos_at' => 'datetime',
        ];
    }

    /**
     * Determine whether the user has a pending email change.
     */
    public function getHasPendingEmailAttribute(): bool
    {
        return $this->pending_email !== null;
    }

    /**
     * The user's active subscription.
     * Uses a constrained query to only return active/grace/billing-retry subscriptions.
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(Subscription::class)->latestOfMany()->where(function ($query) {
            $query->whereIn('status', [
                SubscriptionStatus::Active->value,
                SubscriptionStatus::BillingRetry->value,
                SubscriptionStatus::GracePeriod->value,
            ]);
        });
    }

    /**
     * All subscriptions for the user (including expired).
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * Whether the user has an active subscription.
     * Respects subscription_override: 'grant' forces true, 'revoke' forces false.
     */
    public function getIsSubscribedAttribute(): bool
    {
        if ($this->subscription_override === 'grant') {
            return true;
        }

        if ($this->subscription_override === 'revoke') {
            return false;
        }

        return $this->subscription !== null;
    }

    /**
     * The user's current plan (product ID) or null.
     */
    public function getPlanAttribute(): ?string
    {
        return $this->subscription?->revenuecat_product_id;
    }

    /**
     * When the user's subscription expires.
     */
    public function getExpiresAtAttribute(): ?Carbon
    {
        return $this->subscription?->expires_at;
    }

    /**
     * When the user's trial ends (null if not on trial).
     */
    public function getTrialEndsAtAttribute(): ?Carbon
    {
        $sub = $this->subscription;
        if ($sub && $sub->isTrial()) {
            return $sub->expires_at;
        }

        return null;
    }

    /**
     * Check if the user has a specific entitlement (by semantic gate name or raw RC ID).
     * Resolves semantic names via config/revenuecat.php entitlements mapping.
     * Respects subscription_override: 'grant' grants all entitlements, 'revoke' denies all.
     */
    public function hasEntitlement(string $entitlement): bool
    {
        if ($this->subscription_override === 'grant') {
            return true;
        }

        if ($this->subscription_override === 'revoke') {
            return false;
        }

        $sub = $this->subscription;
        if (! $sub) {
            return false;
        }

        // Resolve semantic gate name to RC entitlement ID
        $rcEntitlementId = config("revenuecat.entitlements.{$entitlement}", $entitlement);

        return $sub->hasEntitlement($rcEntitlementId);
    }

    /**
     * Whether the user account is banned.
     */
    public function getIsBannedAttribute(): bool
    {
        return $this->banned_at !== null;
    }

    /**
     * All files uploaded by this user.
     */
    public function files(): HasMany
    {
        return $this->hasMany(File::class);
    }

    /**
     * Placeholder for generation history (Phase 8).
     * Returns an empty relation until the Generation model exists.
     */
    public function generations(): HasMany
    {
        return $this->hasMany(Generation::class);
    }

    /**
     * FCM device tokens registered by this user for push notifications.
     */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    /**
     * Whether the user is a superadmin.
     * Used by Filament's canAccessPanel to gate /admin access.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_superadmin === true;
    }

    /**
     * Only superadmins can initiate impersonation.
     */
    public function canImpersonate(): bool
    {
        return $this->is_superadmin === true;
    }

    /**
     * Superadmin accounts cannot be impersonated.
     */
    public function canBeImpersonated(): bool
    {
        return $this->is_superadmin !== true;
    }
}
