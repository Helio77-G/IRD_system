<?php

namespace App\Actions\Order;

use App\Events\TrayPickupRequested;
use App\Models\RoomOrder;
use Illuminate\Support\Facades\Log;

class RequestTrayPickupAction
{
    public function execute(RoomOrder $order): RoomOrder
    {
        if (! $order->tray_pickup_requested_at) {
            $order->update(['tray_pickup_requested_at' => now()]);
        }

        $order->refresh()->load(['room', 'items', 'pmsFolioLogs']);

        try {
            TrayPickupRequested::dispatch($order);
        } catch (\Throwable $e) {
            Log::info('[TrayPickupRequested] Reverb broadcast skipped (socket offline)', ['error' => $e->getMessage()]);
        }

        return $order;
    }
}
