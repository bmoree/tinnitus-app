<?php

namespace Tests\Feature\Generation;

use App\Events\GenerationCompleted;
use App\Events\GenerationFailed;
use App\Models\Generation;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Tests\TestCase;

class BroadcastTest extends TestCase
{
    public function test_generation_completed_broadcasts_on_user_private_channel(): void
    {
        $user = User::factory()->create();
        $generation = Generation::factory()->completed()->create(['user_id' => $user->id]);

        $event = new GenerationCompleted($generation);
        $channels = $event->broadcastOn();

        $this->assertNotEmpty($channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        // PrivateChannel prepends 'private-' to the channel name internally
        $this->assertEquals("private-user.{$user->id}", $channels[0]->name);
    }

    public function test_generation_failed_broadcasts_on_user_private_channel(): void
    {
        $user = User::factory()->create();
        $generation = Generation::factory()->failed()->create(['user_id' => $user->id]);

        $event = new GenerationFailed($generation);
        $channels = $event->broadcastOn();

        $this->assertNotEmpty($channels);
        $this->assertInstanceOf(PrivateChannel::class, $channels[0]);
        // PrivateChannel prepends 'private-' to the channel name internally
        $this->assertEquals("private-user.{$user->id}", $channels[0]->name);
    }
}
