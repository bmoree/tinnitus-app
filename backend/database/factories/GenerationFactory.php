<?php

namespace Database\Factories;

use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Generation>
 */
class GenerationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'type' => 'test_generation',
            'status' => GenerationStatus::Pending,
            'input' => null,
            'result_url' => null,
            'result_file_id' => null,
            'error' => null,
            'started_at' => null,
            'completed_at' => null,
            'failed_at' => null,
            'attempts' => 0,
        ];
    }

    /**
     * Generation is actively processing.
     */
    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => GenerationStatus::Processing,
            'started_at' => now(),
            'attempts' => 1,
        ]);
    }

    /**
     * Generation has completed successfully.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => GenerationStatus::Completed,
            'started_at' => now()->subMinutes(5),
            'completed_at' => now(),
            'result_url' => 'https://example.com/result.json',
            'attempts' => 1,
        ]);
    }

    /**
     * Generation has failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => GenerationStatus::Failed,
            'started_at' => now()->subMinutes(5),
            'failed_at' => now(),
            'error' => 'Test failure message',
            'attempts' => 3,
        ]);
    }
}
