<?php

namespace Database\Factories;

use App\Models\WebhookEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebhookEvent>
 */
class WebhookEventFactory extends Factory
{
    protected $model = WebhookEvent::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => fake()->uuid(),
            'event_type' => 'INITIAL_PURCHASE',
            'app_user_id' => fake()->uuid(),
            'payload' => [
                'event' => [
                    'type' => 'INITIAL_PURCHASE',
                    'app_user_id' => 'test',
                    'product_id' => 'monthly_premium',
                ],
            ],
            'processed_at' => null,
        ];
    }

    /**
     * Mark the webhook event as processed.
     */
    public function processed(): static
    {
        return $this->state(fn (array $attributes) => [
            'processed_at' => now(),
        ]);
    }
}
