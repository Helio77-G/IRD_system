<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RoomOrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'menu_item_id' => $this->menu_item_id,
            'item_name' => $this->item_name,
            'kitchen_station' => $this->kitchen_station,
            'unit_price' => (float) $this->unit_price,
            'modifiers_total' => (float) $this->modifiers_total,
            'quantity' => $this->quantity,
            'line_total' => (float) $this->line_total,
            'selected_modifiers' => $this->selected_modifiers ?? [],
            'special_notes' => $this->special_notes,
            'item_status' => $this->item_status,
        ];
    }
}
