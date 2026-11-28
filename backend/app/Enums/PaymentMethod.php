<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case ChargeToRoom = 'charge_to_room';
    case RoomFolio = 'room_folio'; // Alias kept for backward compatibility
    case CardOnDelivery = 'card_on_delivery';
    case CashOnDelivery = 'cash_on_delivery';
    case Complimentary = 'complimentary';

    public function postsToPmsFolio(): bool
    {
        return in_array($this, [self::ChargeToRoom, self::RoomFolio], true);
    }
}
