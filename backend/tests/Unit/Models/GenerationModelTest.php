<?php

namespace Tests\Unit\Models;

use App\Enums\GenerationStatus;
use App\Models\Generation;
use App\Models\User;
use Tests\TestCase;

class GenerationModelTest extends TestCase
{
    public function test_default_status_is_pending(): void
    {
        $generation = Generation::factory()->create();

        $this->assertSame(GenerationStatus::Pending, $generation->status);
    }

    public function test_processing_state_sets_started_at(): void
    {
        $generation = Generation::factory()->processing()->create();

        $this->assertNotNull($generation->started_at);
    }

    public function test_completed_state_sets_result_url_and_completed_at(): void
    {
        $generation = Generation::factory()->completed()->create();

        $this->assertNotNull($generation->result_url);
        $this->assertNotNull($generation->completed_at);
    }

    public function test_failed_state_sets_error_and_failed_at(): void
    {
        $generation = Generation::factory()->failed()->create();

        $this->assertNotNull($generation->error);
        $this->assertNotNull($generation->failed_at);
        $this->assertSame(3, $generation->attempts);
    }

    public function test_generation_belongs_to_user(): void
    {
        $user = User::factory()->create();
        $generation = Generation::factory()->create(['user_id' => $user->id]);

        $this->assertSame($user->id, $generation->user->id);
    }
}
