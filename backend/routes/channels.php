<?php

use App\Models\RoomOrder;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels (Laravel Reverb)
|--------------------------------------------------------------------------
*/

Broadcast::channel('kitchen.orders', function (User $user): bool {
    return $user->hasAnyRole(['super_admin', 'manager', 'kitchen']);
});

Broadcast::channel('butler.deliveries', function (User $user): bool {
    return $user->hasAnyRole(['super_admin', 'manager', 'butler', 'front_desk']);
});

Broadcast::channel('room-order.{orderUuid}', function (?User $user, string $orderUuid): bool {
    if ($user && $user->hasAnyRole(['super_admin', 'manager', 'kitchen', 'butler', 'front_desk'])) {
        return true;
    }

    return RoomOrder::where('uuid', $orderUuid)->exists();
});
