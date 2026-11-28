<?php

namespace App\Events;

use App\Models\RoomOrder;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TrayPickupRequested implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public RoomOrder $order) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('butler.deliveries'),
            new PrivateChannel('room-order.'.$this->order->uuid),
        ];
    }

    public function broadcastAs(): string
    {
        return 'tray.pickup.requested';
    }

    public function broadcastWith(): array
    {
        return [
            'uuid' => $this->order->uuid,
            'order_number' => $this->order->order_number,
            'room_number' => $this->order->room?->room_number,
            'requested_at' => $this->order->tray_pickup_requested_at?->toIso8601String(),
        ];
    }
}
