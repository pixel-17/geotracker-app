<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class GpsUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly int     $routeId,
        public readonly float   $latitude,
        public readonly float   $longitude,
        public readonly float   $speed,
        public readonly ?string $plate,
        public readonly string  $recordedAt,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('gps.route.' . $this->routeId), // Canal por ruta
            new Channel('gps.fleet'),                    // Canal global flota
        ];
    }

    public function broadcastAs(): string
    {
        return 'location.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'route_id'    => $this->routeId,
            'latitude'    => $this->latitude,
            'longitude'   => $this->longitude,
            'speed'       => $this->speed,
            'plate'       => $this->plate,
            'recorded_at' => $this->recordedAt,
        ];
    }
}
