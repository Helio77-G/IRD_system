<?php

namespace App\Enums;

enum QrSessionStatus: string
{
    case Active = 'active';
    case Expired = 'expired';
    case Revoked = 'revoked';
    case CheckedOut = 'checked_out';
}
