<?php

namespace App\Events;

use App\Models\RoomOrder;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderStatusUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public RoomOrder $order,
        public string $previousStatus
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('kitchen.orders'),
            new PrivateChannel('butler.deliveries'),
            new PrivateChannel('room-order.'.$this->order->uuid),
        ];
    }

    public function broadcastAs(): string
    {
        return 'order.status.updated';
    }

    public function broadcastWith(): array
    {
        $this->order->loadMissing(['room']);

        return [
            'id' => $this->order->id,
            'uuid' => $this->order->uuid,
            'order_number' => $this->order->order_number,
            'room_number' => $this->order->room?->room_number,
            'previous_status' => $this->previousStatus,
            'status' => $this->order->status->value,
            'allowed_next_statuses' => collect($this->order->status->allowedNextStatuses())
                ->map(fn ($s) => $s->value)
                ->values()
                ->all(),
            'payment_status' => $this->order->payment_status->value,
            'accepted_at' => $this->order->accepted_at?->toIso8601String(),
            'cooking_at' => $this->order->cooking_at?->toIso8601String(),
            'ready_at' => $this->order->ready_at?->toIso8601String(),
            'delivered_at' => $this->order->delivered_at?->toIso8601String(),
            'cancelled_at' => $this->order->cancelled_at?->toIso8601String(),
            'updated_at' => $this->order->updated_at?->toIso8601String(),
        ];
    }
}
