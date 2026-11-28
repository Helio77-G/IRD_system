<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'room_number' => $this->room_number,
            'floor' => $this->floor,
            'wing' => $this->wing,
            'room_type' => $this->room_type,
            'status' => $this->status?->value ?? $this->status,
            'is_vip' => (bool) $this->is_vip,
            'pin_required' => (bool) $this->pin_required,
            'current_guest_name' => $this->current_guest_name,
            'current_reservation_id' => $this->current_reservation_id,
            'checked_in_at' => $this->checked_in_at?->toIso8601String(),
            'ird_enabled' => (bool) $this->ird_enabled,
        ];
    }
}
