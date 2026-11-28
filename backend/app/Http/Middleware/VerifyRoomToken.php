<?php

namespace App\Http\Middleware;

use App\Enums\QrSessionStatus;
use App\Enums\RoomStatus;
use App\Models\QrSession;
use App\Models\Room;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class VerifyRoomToken
{
    private const MAX_PIN_ATTEMPTS = 5;

    private const PIN_LOCKOUT_SECONDS = 300;

    /**
     * Validate guest room QR session token, verify the room is currently Occupied (Checked-In),
     * confirm room_number & dynamic session_token match, and enforce optional/required check-in PIN.
     *
     * Usage:
     *  - 'verify.room.token'             -> Validates occupied room & matching session token
     *  - 'verify.room.token:require_pin' -> Also verifies check-in PIN (last 4 digits of phone / PIN)
     */
    public function handle(Request $request, Closure $next, ?string $mode = null): Response
    {
        $providedToken = $this->extractToken($request);
        $providedRoomNumber = $this->extractRoomNumber($request);

        if (! $providedToken) {
            return response()->json([
                'code' => 'MISSING_ROOM_TOKEN',
                'message' => 'Missing suite session token. Please scan the QR stand inside your suite.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // Resolve active session from qr_sessions table
        $session = QrSession::with('room')
            ->where('session_token', $providedToken)
            ->first();

        // Fallback: allow direct PMS check-in dynamic room token if room_number & rooms.session_token match
        if (! $session && $providedRoomNumber) {
            $room = Room::where('room_number', $providedRoomNumber)->first();
            if ($room && $room->session_token && hash_equals($room->session_token, $providedToken)) {
                $session = $room->activeQrSessions()->latest()->first();
            }
        }

        if (! $session || ! $session->room) {
            return response()->json([
                'code' => 'INVALID_ROOM_TOKEN',
                'message' => 'Invalid suite dining token. Please scan your room QR code again.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $room = $session->room;

        // 1. Validate room_number match when supplied by client
        if ($providedRoomNumber !== null && strcasecmp($room->room_number, $providedRoomNumber) !== 0) {
            return response()->json([
                'code' => 'ROOM_NUMBER_MISMATCH',
                'message' => 'Room number does not match the active dining session.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // 2. Validate QR session lifecycle & expiration
        if ($session->status !== QrSessionStatus::Active) {
            return response()->json([
                'code' => 'SESSION_INACTIVE',
                'message' => 'Your in-room dining session is no longer active. Please scan your room QR code again.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($session->expires_at->isPast()) {
            $session->update(['status' => QrSessionStatus::Expired]);

            return response()->json([
                'code' => 'SESSION_EXPIRED',
                'message' => 'Your in-room dining session has expired. Please scan your room QR code again.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // 3. Validate Room is currently Occupied (Checked-In) and IRD is enabled
        if ($room->status !== RoomStatus::Occupied) {
            $session->update([
                'status' => QrSessionStatus::CheckedOut,
                'revoked_at' => now(),
            ]);

            return response()->json([
                'code' => 'ROOM_NOT_OCCUPIED',
                'message' => 'In-room dining is available for checked-in occupied suites only.',
            ], Response::HTTP_FORBIDDEN);
        }

        if (! $room->ird_enabled) {
            return response()->json([
                'code' => 'IRD_DISABLED',
                'message' => 'In-room dining is currently unavailable for this suite. Please contact Concierge.',
            ], Response::HTTP_FORBIDDEN);
        }

        // 4. Validate token belongs to the current PMS check-in stay (prevents cross-stay replay)
        $tokenMatchesRoom = $room->session_token && hash_equals($room->session_token, $session->session_token);
        $reservationMatchesRoom = $room->current_reservation_id
            && $session->pms_reservation_id
            && hash_equals($room->current_reservation_id, $session->pms_reservation_id);

        if (! $tokenMatchesRoom && ! $reservationMatchesRoom) {
            $session->update([
                'status' => QrSessionStatus::Revoked,
                'revoked_at' => now(),
            ]);

            return response()->json([
                'code' => 'STALE_RESERVATION_SESSION',
                'message' => 'This session belongs to a previous stay. Please scan your suite QR code again.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        // 5. Optional or Required Check-In PIN Verification (last 4 digits of phone / check-in PIN)
        $providedPin = $this->extractPinCode($request);
        $mustVerifyPin = ($mode === 'require_pin') && $room->pin_required && ! empty($room->pin_code);

        if (($mustVerifyPin && ! $session->isPinVerified()) || (! empty($providedPin) && ! empty($room->pin_code))) {
            $pinResponse = $this->verifyPinOrFail($request, $room, $session, $providedPin);
            if ($pinResponse !== null) {
                return $pinResponse;
            }
        }

        $session->forceFill(['last_activity_at' => now()])->saveQuietly();
        $request->attributes->set('qr_session', $session);
        $request->attributes->set('verified_room', $room);

        return $next($request);
    }

    protected function verifyPinOrFail(
        Request $request,
        Room $room,
        QrSession $session,
        ?string $providedPin
    ): ?Response {
        if (empty($providedPin)) {
            return response()->json([
                'code' => 'PIN_VERIFICATION_REQUIRED',
                'pin_required' => true,
                'message' => 'Please enter your 4-digit check-in PIN (or last 4 digits of your registered phone) to confirm your order.',
            ], Response::HTTP_FORBIDDEN);
        }

        $rateLimitKey = sprintf('ird_pin_attempts:%d:%s', $room->id, $request->ip());

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::MAX_PIN_ATTEMPTS)) {
            $retryAfter = RateLimiter::availableIn($rateLimitKey);

            return response()->json([
                'code' => 'PIN_TOO_MANY_ATTEMPTS',
                'retry_after_seconds' => $retryAfter,
                'message' => "Too many incorrect PIN attempts. Please wait {$retryAfter} seconds or contact Concierge.",
            ], Response::HTTP_TOO_MANY_REQUESTS);
        }

        if (! $room->verifyPin($providedPin)) {
            RateLimiter::hit($rateLimitKey, self::PIN_LOCKOUT_SECONDS);

            return response()->json([
                'code' => 'INVALID_ROOM_PIN',
                'pin_required' => true,
                'attempts_remaining' => RateLimiter::remaining($rateLimitKey, self::MAX_PIN_ATTEMPTS),
                'message' => 'Incorrect suite check-in PIN. Please verify the last 4 digits of your registered phone number.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        RateLimiter::clear($rateLimitKey);
        $session->forceFill(['pin_verified_at' => now()])->saveQuietly();

        return null;
    }

    protected function extractToken(Request $request): ?string
    {
        return $request->header('X-Room-Token')
            ?: $request->header('X-QR-Session-Token')
            ?: $request->query('session_token');
    }

    protected function extractRoomNumber(Request $request): ?string
    {
        $value = $request->header('X-Room-Number')
            ?: $request->route('room_number')
            ?: $request->query('room_number');

        return $value !== null && trim((string) $value) !== '' ? trim((string) $value) : null;
    }

    protected function extractPinCode(Request $request): ?string
    {
        $value = $request->header('X-Room-Pin') ?: $request->input('pin_code');

        return $value !== null && trim((string) $value) !== '' ? trim((string) $value) : null;
    }
}
