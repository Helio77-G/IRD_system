<?php

namespace App\Enums;

enum PmsFolioAction: string
{
    case Charge = 'charge';
    case Void = 'void';
    case Refund = 'refund';
    case Adjustment = 'adjustment';
}
