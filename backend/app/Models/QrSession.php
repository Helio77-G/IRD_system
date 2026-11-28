<?php

namespace App\Models;

use App\Enums\QrSessionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QrSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_id',
        'session_token',
        'pms_reservation_id',
        'guest_name',
        'guest_phone',
        'device_fingerprint',
        'user_agent',
        'ip_address',
        'language',
        'status',
        'pin_verified_at',
        'last_activity_at',
        'expires_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => QrSessionStatus::class,
            'pin_verified_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (QrSession $session): void {
            if (empty($session->session_token)) {
                $session->session_token = bin2hex(random_bytes(32));
            }
        });
    }

    public function isPinVerified(): bool
    {
        return $this->pin_verified_at !== null;
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(RoomOrder::class);
    }
}
