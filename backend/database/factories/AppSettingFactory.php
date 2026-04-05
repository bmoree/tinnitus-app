<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\AppSetting>
 */
class AppSettingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'paid_mode' => false,
            'support_email' => 'support@example.com',
            'tos_url' => 'https://example.com/terms',
            'privacy_url' => 'https://example.com/privacy',
            'tos_version' => '1.0',
        ];
    }

    /**
     * Indicate that paid mode is enabled.
     */
    public function paidMode(): static
    {
        return $this->state(fn (array $attributes) => [
            'paid_mode' => true,
        ]);
    }
}
