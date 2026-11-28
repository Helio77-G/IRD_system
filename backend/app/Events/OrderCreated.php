<?php

namespace App\Events;

use App\Models\RoomOrder;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderCreated implements ShouldBroadcastNow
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
        return 'order.created';
    }

    public function broadcastWith(): array
    {
        $this->order->loadMissing(['room', 'items']);

        return [
            'id' => $this->order->id,
            'uuid' => $this->order->uuid,
            'order_number' => $this->order->order_number,
            'room_number' => $this->order->room?->room_number,
            'guest_name' => $this->order->guest_name,
            'is_vip' => (bool) $this->order->is_vip,
            'status' => $this->order->status->value,
            'payment_method' => $this->order->payment_method->value,
            'payment_status' => $this->order->payment_status->value,
            'total_amount' => (float) $this->order->total_amount,
            'currency' => $this->order->currency,
            'allergy_notes' => $this->order->allergy_notes,
            'special_instructions' => $this->order->special_instructions,
            'items_count' => $this->order->items->sum('quantity'),
            'created_at' => $this->order->created_at?->toIso8601String(),
        ];
    }
}
