<?php

namespace App\Fakes;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

class RevenueCatFake
{
    /** @var array<string, array<string, mixed>> */
    public array $subscribers = [];

    public bool $shouldFail = false;

    /**
     * Register the fake — call Http::fake() targeting the RC API base URL.
     * Returns the instance for fluent chaining.
     *
     * Uses a single closure that reads state from the instance at request time,
     * so that chained configuration methods (shouldFail, withSubscriber) take effect
     * without needing to re-register the fake.
     */
    public static function setUp(): self
    {
        $fake = new self;
        $fake->register();

        return $fake;
    }

    /**
     * Configure a subscriber response for a given app_user_id.
     * $subscriberData should match RC REST API v1 subscriber shape:
     *
     * @param  array{entitlements?: array<string, mixed>, subscriptions?: array<string, mixed>}  $subscriberData
     */
    public function withSubscriber(string $appUserId, array $subscriberData): self
    {
        $this->subscribers[$appUserId] = $subscriberData;

        return $this;
    }

    /**
     * Make all RC API calls return 500.
     */
    public function shouldFail(): self
    {
        $this->shouldFail = true;

        return $this;
    }

    /**
     * Build a webhook payload matching RevenueCat webhook format.
     *
     * @param  array<string, mixed>  $overrides  Override specific fields in the event
     * @return array<string, mixed>
     */
    public static function webhookPayload(string $eventType, string $appUserId, array $overrides = []): array
    {
        $defaults = [
            'api_version' => '1.0',
            'event' => array_merge([
                'id' => fake()->uuid(),
                'type' => $eventType,
                'app_user_id' => $appUserId,
                'aliases' => [$appUserId],
                'original_app_user_id' => $appUserId,
                'product_id' => 'monthly_premium',
                'entitlement_ids' => ['premium'],
                'purchased_at_ms' => now()->subDay()->timestamp * 1000,
                'expiration_at_ms' => now()->addDays(30)->timestamp * 1000,
                'store' => 'RC_BILLING',
                'environment' => 'PRODUCTION',
                'country_code' => 'US',
                'currency' => 'USD',
                'price' => 9.99,
                'price_in_purchased_currency' => 9.99,
                'is_family_share' => false,
                'period_type' => 'NORMAL',
            ], $overrides),
        ];

        return $defaults;
    }

    /**
     * Register Http::fake patterns for RC API base URL.
     * The closure captures $this so that chained configuration (shouldFail, withSubscriber)
     * is reflected in subsequent requests without re-registering the fake.
     */
    private function register(): void
    {
        $apiBaseUrl = config('revenuecat.api_base_url', 'https://api.revenuecat.com/v1');
        $fake = $this;

        Http::fake(function (Request $request) use ($apiBaseUrl, $fake) {
            if (! str_starts_with($request->url(), $apiBaseUrl)) {
                return null;
            }

            if ($fake->shouldFail) {
                return Http::response(['message' => 'Internal Server Error'], 500);
            }

            // Extract app_user_id from URL: /subscribers/{app_user_id}
            $pattern = '#/subscribers/([^/?]+)#';
            if (preg_match($pattern, $request->url(), $matches)) {
                $appUserId = urldecode($matches[1]);

                if (isset($fake->subscribers[$appUserId])) {
                    return Http::response([
                        'subscriber' => $fake->subscribers[$appUserId],
                    ]);
                }

                // Default empty subscriber response
                return Http::response([
                    'subscriber' => [
                        'entitlements' => [],
                        'subscriptions' => [],
                        'non_subscriptions' => [],
                        'other_purchases' => [],
                    ],
                ]);
            }

            return Http::response([], 200);
        });
    }
}
