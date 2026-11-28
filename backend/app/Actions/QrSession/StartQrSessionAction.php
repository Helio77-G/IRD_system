<?php

namespace App\Actions\QrSession;

use App\Enums\QrSessionStatus;
use App\Enums\RoomStatus;
use App\Models\QrSession;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StartQrSessionAction
{
    /**
     * Validate a room QR secret token (or dynamic check-in session_token) and issue an active dining session.
     */
    public function execute(string $qrSecretToken, Request $request): QrSession
    {
        $room = Room::where('qr_secret_token', $qrSecretToken)
            ->orWhere('session_token', $qrSecretToken)
            ->first();

        if (! $room) {
            throw ValidationException::withMessages([
                'qr_secret_token' => ['Invalid or expired suite QR code. Please contact Concierge.'],
            ]);
        }

        if ($room->status !== RoomStatus::Occupied) {
            throw ValidationException::withMessages([
                'qr_secret_token' => ['This suite is not currently checked in. In-room dining is available for occupied suites only.'],
            ]);
        }

        if (! $room->ird_enabled) {
            throw ValidationException::withMessages([
                'qr_secret_token' => ['In-room dining is temporarily paused for this suite. Please dial 0 for Concierge.'],
            ]);
        }

        // Ensure occupied room has a dynamic check-in session_token
        if (empty($room->session_token)) {
            $room->update(['session_token' => bin2hex(random_bytes(32))]);
        }

        $ttlHours = (int) config('ird.qr_session_ttl_hours', 24);

        $session = QrSession::create([
            'room_id' => $room->id,
            'pms_reservation_id' => $room->current_reservation_id,
            'guest_name' => $request->input('guest_name') ?: $room->current_guest_name,
            'guest_phone' => $request->input('guest_phone') ?: $room->current_guest_phone,
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
            'ip_address' => $request->ip(),
            'language' => $request->input('language', 'en'),
            'status' => QrSessionStatus::Active,
            'last_activity_at' => now(),
            'expires_at' => now()->addHours($ttlHours),
        ]);

        return $session->load('room');
    }
}
