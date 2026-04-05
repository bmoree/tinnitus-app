<?php

namespace Tests\Unit\Events;

use App\Events\GenerationCompleted;
use App\Events\GenerationFailed;
use App\Events\GenerationStarted;
use App\Models\Generation;
use Illuminate\Broadcasting\PrivateChannel;
use Tests\TestCase;

class GenerationEventsTest extends TestCase
{
    public function test_generation_started_broadcasts_on_correct_channel(): void
    {
        $generation = Generation::factory()->processing()->create();

        $event = new GenerationStarted($generation);
        $channels = $event->broadcastOn();

        $this->assertCount(1, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertStringContainsString("user.{$generation->user_id}", $channels[0]->name);
    }

    public function test_generation_started_has_correct_payload(): void
    {
        $generation = Generation::factory()->processing()->create();

        $event = new GenerationStarted($generation);
        $payload = $event->broadcastWith();

        $this->assertArrayHasKey('id', $payload);
        $this->assertArrayHasKey('status', $payload);
        $this->assertSame($generation->id, $payload['id']);
    }

    public function test_generation_completed_broadcasts_on_correct_channel(): void
    {
        $generation = Generation::factory()->completed()->create();

        $event = new GenerationCompleted($generation);
        $channels = $event->broadcastOn();

        $this->assertCount(1, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertStringContainsString("user.{$generation->user_id}", $channels[0]->name);
    }

    public function test_generation_completed_has_correct_payload(): void
    {
        $generation = Generation::factory()->completed()->create();

        $event = new GenerationCompleted($generation);
        $payload = $event->broadcastWith();

        $this->assertArrayHasKey('id', $payload);
        $this->assertArrayHasKey('status', $payload);
        $this->assertArrayHasKey('result_url', $payload);
        $this->assertSame($generation->id, $payload['id']);
        $this->assertNotNull($payload['result_url']);
    }

    public function test_generation_failed_broadcasts_on_correct_channel(): void
    {
        $generation = Generation::factory()->failed()->create();

        $event = new GenerationFailed($generation);
        $channels = $event->broadcastOn();

        $this->assertCount(1, $channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        $this->assertStringContainsString("user.{$generation->user_id}", $channels[0]->name);
    }

    public function test_generation_failed_has_correct_payload(): void
    {
        $generation = Generation::factory()->failed()->create();

        $event = new GenerationFailed($generation);
        $payload = $event->broadcastWith();

        $this->assertArrayHasKey('id', $payload);
        $this->assertArrayHasKey('status', $payload);
        $this->assertArrayHasKey('error', $payload);
        $this->assertSame($generation->id, $payload['id']);
        $this->assertNotNull($payload['error']);
    }
}
