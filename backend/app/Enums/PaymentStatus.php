<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case PostedToPms = 'posted_to_pms';
    case Paid = 'paid';
    case Failed = 'failed';
    case Voided = 'voided';
    case Refunded = 'refunded';
}
