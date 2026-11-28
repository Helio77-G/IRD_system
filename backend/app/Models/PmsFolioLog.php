<?php

namespace App\Models;

use App\Enums\PmsFolioAction;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PmsFolioLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_order_id',
        'room_id',
        'initiated_by_user_id',
        'idempotency_key',
        'pms_provider',
        'pms_reservation_id',
        'pms_folio_number',
        'pms_transaction_id',
        'action_type',
        'amount',
        'currency',
        'status',
        'attempt_count',
        'http_status_code',
        'request_payload',
        'response_payload',
        'error_message',
        'posted_at',
        'next_retry_at',
    ];

    protected function casts(): array
    {
        return [
            'action_type' => PmsFolioAction::class,
            'amount' => 'decimal:2',
            'attempt_count' => 'integer',
            'http_status_code' => 'integer',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'posted_at' => 'datetime',
            'next_retry_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(RoomOrder::class, 'room_order_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by_user_id');
    }
}
