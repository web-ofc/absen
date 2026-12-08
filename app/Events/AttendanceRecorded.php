<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AttendanceRecorded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int $userId,
        public readonly ?int $atasanKaryawanId,
        public readonly array $payload
    ) {
    }

    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('user.' . $this->userId),
            new PrivateChannel('admin.attendance'),
        ];

        if ($this->atasanKaryawanId) {
            $channels[] = new PrivateChannel('atasan.' . $this->atasanKaryawanId);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'attendance.recorded';
    }

    public function broadcastWith(): array
    {
        return $this->payload;
    }
}
