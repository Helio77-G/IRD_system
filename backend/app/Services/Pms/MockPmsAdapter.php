<?php

namespace App\Services\Pms;

use App\Models\PmsFolioLog;
use App\Models\RoomOrder;
use App\Services\Pms\Contracts\PmsAdapterInterface;
use Illuminate\Support\Str;

class MockPmsAdapter implements PmsAdapterInterface
{
    public function postCharge(RoomOrder $order, PmsFolioLog $log): array
    {
        $txnId = 'MOCK-PMS-'.strtoupper(Str::random(10));

        return [
            'success' => true,
            'http_status' => 200,
            'transaction_id' => $txnId,
            'folio_number' => 'FOLIO-WIN1-'.($order->room?->room_number ?? 'SUITE'),
            'payload' => [
                'status' => 'POSTED',
                'hotelCode' => config('ird.pms.hotel_code'),
                'reservationId' => $log->pms_reservation_id,
                'transactionId' => $txnId,
                'amount' => (float) $log->amount,
                'currency' => $log->currency,
                'postedAt' => now()->toIso8601String(),
            ],
            'error' => null,
        ];
    }
}
