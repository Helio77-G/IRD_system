<?php

namespace App\Http\Controllers\Api\V1\Guest;

use App\Actions\QrSession\StartQrSessionAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guest\StartQrSessionRequest;
use App\Http\Resources\QrSessionResource;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QrSessionController extends Controller
{
    /**
     * Local/dev helper endpoint so reviewers can simulate scanning a suite QR stand.
     */
    public function demoRooms(): JsonResponse
    {
        if (! app()->environment(['local', 'testing'])) {
            abort(404);
        }

        $rooms = Room::orderBy('room_number')->get()->map(fn (Room $room) => [
            'id' => $room->id,
            'room_number' => $room->room_number,
            'floor' => $room->floor,
            'wing' => $room->wing,
            'room_type' => $room->room_type,
            'status' => $room->status->value,
            'is_vip' => (bool) $room->is_vip,
            'pin_required' => (bool) $room->pin_required,
            'demo_pin_hint' => $room->current_guest_phone
                ? substr(preg_replace('/\D/', '', $room->current_guest_phone), -4)
                : null,
            'current_guest_name' => $room->current_guest_name,
            'qr_secret_token' => $room->qr_secret_token,
            'session_token' => $room->session_token,
        ]);

        return response()->json(['rooms' => $rooms]);
    }

    /**
     * Start a passwordless in-room dining session from a suite QR secret token.
     */
    public function start(StartQrSessionRequest $request, StartQrSessionAction $action): JsonResponse
    {
        $session = $action->execute($request->validated('qr_secret_token'), $request);

        return response()->json([
            'message' => 'Welcome to private in-room dining.',
            'session' => new QrSessionResource($session),
        ], 201);
    }

    /**
     * Return the currently active QR session attached by VerifyRoomToken middleware.
     */
    public function current(Request $request): JsonResponse
    {
        $session = $request->attributes->get('qr_session');

        return response()->json([
            'session' => new QrSessionResource($session),
        ]);
    }

    /**
     * Explicitly verify the guest's 4-digit check-in PIN (validated by VerifyRoomToken:require_pin).
     */
    public function verifyPin(Request $request): JsonResponse
    {
        $session = $request->attributes->get('qr_session');

        return response()->json([
            'message' => 'Suite check-in PIN verified successfully.',
            'session' => new QrSessionResource($session->refresh()->load('room')),
        ]);
    }

    /**
     * Persist the guest's selected display language ('en' or 'my') on the active QR session.
     */
    public function updateLanguage(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'language' => ['required', 'string', 'in:en,my'],
        ]);

        $session = $request->attributes->get('qr_session');
        $session->update(['language' => $validated['language']]);

        return response()->json([
            'message' => 'Language preference updated.',
            'session' => new QrSessionResource($session->refresh()->load('room')),
        ]);
    }
}
