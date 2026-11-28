<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case ReadyForDelivery = 'ready_for_delivery';
    case OnTheWay = 'on_the_way';
    case Delivered = 'delivered';
    case TrayCollected = 'tray_collected';
    case Cancelled = 'cancelled';
}
