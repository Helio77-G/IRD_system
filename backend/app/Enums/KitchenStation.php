<?php

namespace App\Enums;

enum KitchenStation: string
{
    case HotKitchen = 'hot_kitchen';
    case ColdLarder = 'cold_larder';
    case Pastry = 'pastry';
    case Bar = 'bar';
    case Sommelier = 'sommelier';
}
