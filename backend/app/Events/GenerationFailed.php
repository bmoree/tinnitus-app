<?php

namespace App\Events;

use App\Models\Generation;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GenerationFailed implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Generation $generation) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("user.{$this->generation->user_id}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'generation.failed';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->generation->id,
            'type' => $this->generation->type,
            'status' => $this->generation->status->value,
            'error' => $this->generation->error,
            'failed_at' => $this->generation->failed_at,
        ];
    }
}
