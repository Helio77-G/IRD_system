<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PmsFolioLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pms_provider' => $this->pms_provider,
            'pms_reservation_id' => $this->pms_reservation_id,
            'pms_folio_number' => $this->pms_folio_number,
            'pms_transaction_id' => $this->pms_transaction_id,
            'action_type' => $this->action_type?->value ?? $this->action_type,
            'amount' => (float) $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'posted_at' => $this->posted_at?->toIso8601String(),
        ];
    }
}
