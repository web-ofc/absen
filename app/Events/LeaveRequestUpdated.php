<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LeaveRequestUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly ?int $employeeUserId,
        public readonly ?int $atasanKaryawanId,
        public readonly array $payload
    ) {
    }

    public function broadcastOn(): array
    {
        $channels = [];

        if ($this->employeeUserId) {
            $channels[] = new PrivateChannel('user.' . $this->employeeUserId);
        }

        if ($this->atasanKaryawanId) {
            $channels[] = new PrivateChannel('atasan.' . $this->atasanKaryawanId);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'leave.updated';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
