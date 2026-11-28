<?php

namespace App\Events;

use App\Models\MenuItem;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MenuItemAvailabilityChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public MenuItem $menuItem) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('ird.menu'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'menu.item.availability';
    }

    public function broadcastWith(): array
    {
        return [
            'id' => $this->menuItem->id,
            'slug' => $this->menuItem->slug,
            'is_sold_out' => (bool) $this->menuItem->is_sold_out,
            'is_available' => (bool) $this->menuItem->is_available,
            'stock_quantity' => $this->menuItem->stock_quantity,
        ];
    }
}
