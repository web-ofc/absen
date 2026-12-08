<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Event 1-pintu untuk sinyal realtime Haadhir (Soketi / Pusher v7).
 * Dikirim via queue database (tabel `jobs`) agar request HTTP tetap instan.
 */
class HaadhirRealtimeEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $domain;
    public string $action;
    public array $meta;

    /** @var array<int, array{type: string, name: string}> */
    public array $channelDefs;

    /**
     * @param  string  $domain  Contoh: attendance, leave, sick_leave, early_leave, outside_zone, wfh, approval, announcement
     * @param  string  $action  HTTP method / nama aksi (POST, PUT, DELETE, dll.)
     * @param  array<int, array{type: string, name: string}>  $channelDefs
     * @param  array<string, mixed>  $meta
     */
    public function __construct(string $domain, string $action, array $channelDefs, array $meta = [])
    {
        $this->domain = $domain;
        $this->action = $action;
        $this->channelDefs = $channelDefs;
        $this->meta = $meta;
    }

    public function broadcastOn(): array
    {
        $channels = [];
        foreach ($this->channelDefs as $def) {
            if (($def['type'] ?? 'private') === 'public') {
                $channels[] = new Channel($def['name']);
            } else {
                $channels[] = new PrivateChannel($def['name']);
            }
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'haadhir.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'domain' => $this->domain,
            'action' => $this->action,
            'actor_user_id' => $this->meta['actor_user_id'] ?? null,
            'actor_karyawan_id' => $this->meta['actor_karyawan_id'] ?? null,
            'path' => $this->meta['path'] ?? null,
            'timestamp' => now('Asia/Jakarta')->toIso8601String(),
        ];
    }
}
