<?php

namespace App\Models;

use App\Enums\QrSessionStatus;
use App\Enums\RoomStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Hash;

class Room extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'room_number',
        'pms_room_id',
        'floor',
        'wing',
        'room_type',
        'qr_secret_token',
        'session_token',
        'pin_code',
        'pin_required',
        'status',
        'is_vip',
        'current_guest_name',
        'current_guest_phone',
        'current_reservation_id',
        'checked_in_at',
        'checked_out_at',
        'ird_enabled',
    ];

    protected $hidden = [
        'pin_code',
    ];

    protected function casts(): array
    {
        return [
            'status' => RoomStatus::class,
            'pin_code' => 'hashed',
            'pin_required' => 'boolean',
            'is_vip' => 'boolean',
            'ird_enabled' => 'boolean',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Room $room): void {
            if (empty($room->qr_secret_token)) {
                $room->qr_secret_token = bin2hex(random_bytes(32));
            }

            // Generate a dynamic PMS check-in session token automatically if created as Occupied
            if ($room->status === RoomStatus::Occupied && empty($room->session_token)) {
                $room->session_token = bin2hex(random_bytes(32));
            }
        });
    }

    /**
     * Check a guest into this room from PMS, generating a fresh dynamic session_token and optional PIN.
     */
    public function checkIn(
        string $guestName,
        string $reservationId,
        ?string $guestPhone = null,
        ?string $pinCode = null,
        bool $pinRequired = true,
        bool $isVip = false
    ): QrSession {
        // Revoke any stale sessions from prior stays
        $this->qrSessions()
            ->where('status', QrSessionStatus::Active)
            ->update([
                'status' => QrSessionStatus::CheckedOut,
                'revoked_at' => now(),
            ]);

        $dynamicToken = bin2hex(random_bytes(32));
        $derivedPin = $pinCode ?: ($guestPhone ? substr(preg_replace('/\D/', '', $guestPhone), -4) : null);

        $this->update([
            'status' => RoomStatus::Occupied,
            'session_token' => $dynamicToken,
            'pin_code' => $derivedPin,
            'pin_required' => $pinRequired && ! empty($derivedPin),
            'is_vip' => $isVip,
            'current_guest_name' => $guestName,
            'current_guest_phone' => $guestPhone,
            'current_reservation_id' => $reservationId,
            'checked_in_at' => now(),
            'checked_out_at' => null,
            'ird_enabled' => true,
        ]);

        return $this->qrSessions()->create([
            'session_token' => $dynamicToken,
            'pms_reservation_id' => $reservationId,
            'guest_name' => $guestName,
            'guest_phone' => $guestPhone,
            'status' => QrSessionStatus::Active,
            'last_activity_at' => now(),
            'expires_at' => now()->addHours((int) config('ird.qr_session_ttl_hours', 24)),
        ]);
    }

    /**
     * Check a guest out of this room, immediately invalidating all active QR sessions & dynamic token.
     */
    public function checkOut(): void
    {
        $this->qrSessions()
            ->where('status', QrSessionStatus::Active)
            ->update([
                'status' => QrSessionStatus::CheckedOut,
                'revoked_at' => now(),
            ]);

        $this->update([
            'status' => RoomStatus::Vacant,
            'session_token' => null,
            'pin_code' => null,
            'pin_required' => false,
            'is_vip' => false,
            'current_guest_name' => null,
            'current_guest_phone' => null,
            'current_reservation_id' => null,
            'checked_out_at' => now(),
        ]);
    }

    /**
     * Verify a guest-supplied 4-digit check-in PIN or last 4 phone digits in constant time.
     */
    public function verifyPin(string $candidatePin): bool
    {
        if (empty($this->pin_code)) {
            return false;
        }

        return Hash::check(trim($candidatePin), $this->pin_code);
    }

    public function qrSessions(): HasMany
    {
        return $this->hasMany(QrSession::class);
    }

    public function activeQrSessions(): HasMany
    {
        return $this->hasMany(QrSession::class)->where('status', QrSessionStatus::Active);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(RoomOrder::class);
    }

    public function pmsFolioLogs(): HasMany
    {
        return $this->hasMany(PmsFolioLog::class);
    }
}
