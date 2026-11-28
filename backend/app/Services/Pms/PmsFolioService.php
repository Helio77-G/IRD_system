<?php

namespace App\Services\Pms;

use App\Enums\PaymentStatus;
use App\Enums\PmsFolioAction;
use App\Models\PmsFolioLog;
use App\Models\RoomOrder;
use Illuminate\Support\Str;

class PmsFolioService
{
    public function __construct(
        protected MockPmsAdapter $mockAdapter
    ) {}

    /**
     * Idempotently post an order charge to the guest's active PMS room folio.
     */
    public function postOrderCharge(RoomOrder $order, ?int $initiatedByUserId = null): PmsFolioLog
    {
        $order->loadMissing(['room', 'items']);

        $idempotencyKey = hash('sha256', sprintf('room_order:%d:action:charge', $order->id));

        $existing = PmsFolioLog::where('idempotency_key', $idempotencyKey)->first();
        if ($existing && $existing->status === 'success') {
            return $existing;
        }

        $reservationId = $order->pms_reservation_id ?: ('WALKIN-'.$order->room->room_number);

        $requestPayload = [
            'hotel_code' => config('ird.pms.hotel_code'),
            'order_number' => $order->order_number,
            'room_number' => $order->room->room_number,
            'reservation_id' => $reservationId,
            'amount' => (float) $order->total_amount,
            'currency' => $order->currency,
            'line_items' => $order->items->map(fn ($item) => [
                'code' => $item->pms_item_code ?? 'REV-FOOD-IRD',
                'name' => $item->item_name,
                'qty' => $item->quantity,
                'total' => (float) $item->line_total,
            ])->all(),
        ];

        $log = $existing ?? PmsFolioLog::create([
            'room_order_id' => $order->id,
            'room_id' => $order->room_id,
            'initiated_by_user_id' => $initiatedByUserId,
            'idempotency_key' => $idempotencyKey,
            'pms_provider' => config('ird.pms.driver', 'mock_pms'),
            'pms_reservation_id' => $reservationId,
            'action_type' => PmsFolioAction::Charge,
            'amount' => $order->total_amount,
            'currency' => $order->currency,
            'status' => 'processing',
            'attempt_count' => 1,
            'request_payload' => $requestPayload,
        ]);

        if ($existing) {
            $log->increment('attempt_count');
            $log->update(['status' => 'processing']);
        }

        $result = $this->mockAdapter->postCharge($order, $log);

        if ($result['success']) {
            $log->update([
                'status' => 'success',
                'http_status_code' => $result['http_status'],
                'pms_transaction_id' => $result['transaction_id'],
                'pms_folio_number' => $result['folio_number'],
                'response_payload' => $result['payload'],
                'error_message' => null,
                'posted_at' => now(),
                'next_retry_at' => null,
            ]);

            $order->update(['payment_status' => PaymentStatus::PostedToPms]);
        } else {
            $log->update([
                'status' => 'failed',
                'http_status_code' => $result['http_status'],
                'response_payload' => $result['payload'],
                'error_message' => $result['error'],
                'next_retry_at' => now()->addMinutes(5),
            ]);

            $order->update(['payment_status' => PaymentStatus::Failed]);
        }

        return $log->refresh();
    }

    /**
     * Idempotently void a previously posted PMS folio charge when a pending order is cancelled.
     */
    public function voidOrderCharge(RoomOrder $order, ?int $initiatedByUserId = null): ?PmsFolioLog
    {
        $chargeLog = PmsFolioLog::where('room_order_id', $order->id)
            ->where('action_type', PmsFolioAction::Charge)
            ->where('status', 'success')
            ->first();

        if (! $chargeLog) {
            return null;
        }

        $idempotencyKey = hash('sha256', sprintf('room_order:%d:action:void', $order->id));

        $existingVoid = PmsFolioLog::where('idempotency_key', $idempotencyKey)->first();
        if ($existingVoid && $existingVoid->status === 'success') {
            return $existingVoid;
        }

        $voidTxnId = 'MOCK-VOID-'.strtoupper(Str::random(10));

        $voidLog = $existingVoid ?? PmsFolioLog::create([
            'room_order_id' => $order->id,
            'room_id' => $order->room_id,
            'initiated_by_user_id' => $initiatedByUserId,
            'idempotency_key' => $idempotencyKey,
            'pms_provider' => $chargeLog->pms_provider,
            'pms_reservation_id' => $chargeLog->pms_reservation_id,
            'pms_folio_number' => $chargeLog->pms_folio_number,
            'pms_transaction_id' => $voidTxnId,
            'action_type' => PmsFolioAction::Void,
            'amount' => -1 * abs((float) $chargeLog->amount),
            'currency' => $chargeLog->currency,
            'status' => 'success',
            'attempt_count' => 1,
            'http_status_code' => 200,
            'request_payload' => [
                'void_transaction_id' => $chargeLog->pms_transaction_id,
                'reason' => $order->cancellation_reason ?? 'Cancelled while pending',
            ],
            'response_payload' => [
                'status' => 'VOIDED',
                'voidTransactionId' => $voidTxnId,
                'originalTransactionId' => $chargeLog->pms_transaction_id,
            ],
            'posted_at' => now(),
        ]);

        $order->update(['payment_status' => PaymentStatus::Voided]);

        return $voidLog;
    }
}
