<?php

namespace App\Http\Middleware;

use App\Enums\QrSessionStatus;
use App\Enums\RoomStatus;
use App\Models\QrSession;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyQrSession
{
    /**
     * Validate guest X-QR-Session-Token header against active sessions and occupied rooms.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-QR-Session-Token');

        if (! $token) {
            return response()->json([
                'message' => 'Missing in-room dining session token. Please scan your room QR code.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        $session = QrSession::with('room')
            ->where('session_token', $token)
            ->first();

        if (! $session || $session->status !== QrSessionStatus::Active) {
            return response()->json([
                'message' => 'Your dining session is no longer active. Please scan your room QR code again.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if ($session->expires_at->isPast()) {
            $session->update(['status' => QrSessionStatus::Expired]);

            return response()->json([
                'message' => 'Your dining session has expired. Please scan your room QR code again.',
            ], Response::HTTP_UNAUTHORIZED);
        }

        if (! $session->room || $session->room->status !== RoomStatus::Occupied || ! $session->room->ird_enabled) {
            return response()->json([
                'message' => 'In-room dining is currently unavailable for this room. Please contact Concierge.',
            ], Response::HTTP_FORBIDDEN);
        }

        $session->forceFill(['last_activity_at' => now()])->saveQuietly();
        $request->attributes->set('qr_session', $session);

        return $next($request);
    }
}
