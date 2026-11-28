<?php

namespace App\Http\Controllers\Api\V1\Guest;

use App\Actions\Order\CreateRoomOrderAction;
use App\Actions\Order\RequestTrayPickupAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guest\PlaceRoomOrderRequest;
use App\Http\Resources\RoomOrderResource;
use App\Models\QrSession;
use App\Models\RoomOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GuestOrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        /** @var QrSession $session */
        $session = $request->attributes->get('qr_session');

        $orders = RoomOrder::query()
            ->where('room_id', $session->room_id)
            ->when(
                $session->pms_reservation_id,
                fn ($query) => $query->where('pms_reservation_id', $session->pms_reservation_id),
                fn ($query) => $query->where('qr_session_id', $session->id)
            )
            ->with(['room', 'items', 'pmsFolioLogs'])
            ->latest()
            ->get();

        return response()->json([
            'orders' => RoomOrderResource::collection($orders),
        ]);
    }

    public function store(PlaceRoomOrderRequest $request, CreateRoomOrderAction $action): JsonResponse
    {
        /** @var QrSession $session */
        $session = $request->attributes->get('qr_session');
        $order = $action->execute($session, $request->validated());

        return response()->json([
            'message' => 'Your culinary order has been received by our kitchen.',
            'order' => new RoomOrderResource($order),
        ], 201);
    }

    public function show(Request $request, string $uuid): JsonResponse
    {
        /** @var QrSession $session */
        $session = $request->attributes->get('qr_session');

        $order = RoomOrder::where('uuid', $uuid)
            ->where('room_id', $session->room_id)
            ->with(['room', 'items', 'pmsFolioLogs'])
            ->firstOrFail();

        return response()->json([
            'order' => new RoomOrderResource($order),
        ]);
    }

    public function requestTrayPickup(Request $request, string $uuid, RequestTrayPickupAction $action): JsonResponse
    {   
        /** @var QrSession $session */
        $session = $request->attributes->get('qr_session');

        $order = RoomOrder::where('uuid', $uuid)
            ->where('room_id', $session->room_id)
            ->firstOrFail();

        $updatedOrder = $action->execute($order);

        return response()->js   on([
            'message' => 'Our butler team has been notified to collect your dining tray.',
            'order' => new RoomOrderResource($updatedOrder),
        ]);
    }
}
