<?php

namespace App\Events;

use App\Models\RoomOrder;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderPlaced implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public RoomOrder $order) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('kitchen.orders'),
            new PrivateChannel('room-order.'.$this->order->uuid),
        ];
    }

    public function broadcastAs(): string
    {
        return 'order.placed';
    }

    public function broadcastWith(): array
    {
        $this->order->loadMissing(['room', 'items']);

        return [
            'uuid' => $this->order->uuid,
            'order_number' => $this->order->order_number,
            'room_number' => $this->order->room?->room_number,
            'is_vip' => $this->order->is_vip,
            'status' => $this->order->status->value,
            'total_amount' => $this->order->total_amount,
            'currency' => $this->order->currency,
        ];
    }
}
