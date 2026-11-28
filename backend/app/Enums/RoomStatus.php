<?php

namespace App\Enums;

enum RoomStatus: string
{
    case Vacant = 'vacant';
    case Occupied = 'occupied';
    case Maintenance = 'maintenance';
    case OutOfOrder = 'out_of_order';
}
