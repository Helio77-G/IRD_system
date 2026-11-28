<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class RoomOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'order_number',
        'uuid',
        'room_id',
        'qr_session_id',
        'assigned_chef_id',
        'assigned_butler_id',
        'pms_reservation_id',
        'guest_name',
        'is_vip',
        'status',
        'payment_method',
        'payment_status',
        'subtotal',
        'service_charge_rate',
        'service_charge_amount',
        'tax_rate',
        'tax_amount',
        'delivery_fee',
        'tip_amount',
        'discount_amount',
        'total_amount',
        'currency',
        'guest_count',
        'special_instructions',
        'allergy_notes',
        'scheduled_for',
        'estimated_delivery_at',
        'accepted_at',
        'cooking_at',
        'ready_at',
        'delivered_at',
        'tray_pickup_requested_at',
        'tray_collected_at',
        'cancelled_at',
        'cancellation_reason',
        'telegram_message_id',
    ];

    protected function casts(): array
    {
        return [
            'is_vip' => 'boolean',
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'subtotal' => 'decimal:2',
            'service_charge_rate' => 'decimal:2',
            'service_charge_amount' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'tip_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'guest_count' => 'integer',
            'scheduled_for' => 'datetime',
            'estimated_delivery_at' => 'datetime',
            'accepted_at' => 'datetime',
            'cooking_at' => 'datetime',
            'ready_at' => 'datetime',
            'delivered_at' => 'datetime',
            'tray_pickup_requested_at' => 'datetime',
            'tray_collected_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (RoomOrder $order): void {
            if (empty($order->uuid)) {
                $order->uuid = (string) Str::uuid();
            }

            if (empty($order->order_number)) {
                $order->order_number = sprintf(
                    'IRD-%s-%s',
                    now()->format('Ymd'),
                    strtoupper(Str::random(5))
                );
            }
        });
    }

    public function canTransitionTo(OrderStatus $nextStatus): bool
    {
        return $this->status->canTransitionTo($nextStatus);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function qrSession(): BelongsTo
    {
        return $this->belongsTo(QrSession::class);
    }

    public function assignedChef(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_chef_id');
    }

    public function assignedButler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_butler_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RoomOrderItem::class);
    }

    public function pmsFolioLogs(): HasMany
    {
        return $this->hasMany(PmsFolioLog::class);
    }
}
