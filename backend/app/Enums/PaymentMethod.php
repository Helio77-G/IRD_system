<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case RoomFolio = 'room_folio';
    case CardOnDelivery = 'card_on_delivery';
    case CashOnDelivery = 'cash_on_delivery';
    case Complimentary = 'complimentary';
}
