<?php

namespace App\Events;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class SecurityEventRecorded implements ShouldBroadcastNow
{
    use Dispatchable;

    public function __construct(public array $data) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('security.events')];
    }

    public function broadcastAs(): string
    {
        return 'security.event';
    }

    public function broadcastWith(): array
    {
        return ['data' => $this->data];
    }
}
