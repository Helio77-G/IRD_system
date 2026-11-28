<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QrSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'session_token' => $this->session_token,
            'guest_name' => $this->guest_name,
            'pms_reservation_id' => $this->pms_reservation_id,
            'language' => $this->language,
            'status' => $this->status?->value ?? $this->status,
            'pin_verified' => $this->pin_verified_at !== null,
            'pin_verified_at' => $this->pin_verified_at?->toIso8601String(),
            'expires_at' => $this->expires_at?->toIso8601String(),
            'last_activity_at' => $this->last_activity_at?->toIso8601String(),
            'room' => new RoomResource($this->whenLoaded('room')),
        ];
    }
}
