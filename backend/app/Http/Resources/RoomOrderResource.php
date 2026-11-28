<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomOrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'uuid' => $this->uuid,
            'order_number' => $this->order_number,
            'guest_name' => $this->guest_name,
            'is_vip' => (bool) $this->is_vip,
            'status' => $this->status?->value ?? $this->status,
            'allowed_next_statuses' => collect($this->status?->allowedNextStatuses() ?? [])
                ->map(fn ($s) => $s->value)
                ->values()
                ->all(),
            'payment_method' => $this->payment_method?->value ?? $this->payment_method,
            'payment_status' => $this->payment_status?->value ?? $this->payment_status,
            'subtotal' => (float) $this->subtotal,
            'service_charge_rate' => (float) $this->service_charge_rate,
            'service_charge_amount' => (float) $this->service_charge_amount,
            'tax_rate' => (float) $this->tax_rate,
            'tax_amount' => (float) $this->tax_amount,
            'delivery_fee' => (float) $this->delivery_fee,
            'tip_amount' => (float) $this->tip_amount,
            'discount_amount' => (float) $this->discount_amount,
            'total_amount' => (float) $this->total_amount,
            'currency' => $this->currency,
            'guest_count' => $this->guest_count,
            'special_instructions' => $this->special_instructions,
            'allergy_notes' => $this->allergy_notes,
            'scheduled_for' => $this->scheduled_for?->toIso8601String(),
            'estimated_delivery_at' => $this->estimated_delivery_at?->toIso8601String(),
            'accepted_at' => $this->accepted_at?->toIso8601String(),
            'cooking_at' => $this->cooking_at?->toIso8601String(),
            'ready_at' => $this->ready_at?->toIso8601String(),
            'delivered_at' => $this->delivered_at?->toIso8601String(),
            'tray_pickup_requested_at' => $this->tray_pickup_requested_at?->toIso8601String(),
            'tray_collected_at' => $this->tray_collected_at?->toIso8601String(),
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
            'cancellation_reason' => $this->cancellation_reason,
            'telegram_message_id' => $this->telegram_message_id,
            'created_at' => $this->created_at?->toIso8601String(),
            'room' => new RoomResource($this->whenLoaded('room')),
            'items' => RoomOrderItemResource::collection($this->whenLoaded('items')),
            'pms_folio_logs' => PmsFolioLogResource::collection($this->whenLoaded('pmsFolioLogs')),
        ];
    }
}
