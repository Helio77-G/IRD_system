<?php

namespace App\Http\Controllers\Api\Ird;

use App\Actions\Order\CreateRoomOrderAction;
use App\Actions\Order\RequestTrayPickupAction;
use App\Actions\Order\UpdateOrderStatusAction;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Guest\PlaceRoomOrderRequest;
use App\Http\Resources\RoomOrderResource;
use App\Models\QrSession;
use App\Models\RoomOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * GET /api/ird/orders
     */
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

    /**
     * POST /api/ird/orders
     * Transactional order creation with stock validation, 10% service charge, 5% tax,
     * automatic PMS Active Folio posting (charge_to_room), Reverb broadcast, and Telegram alert.
     */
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

    /**
     * GET /api/ird/orders/{uuid}
     */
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

    /**
     * POST /api/ird/orders/{uuid}/cancel
     * Allowed strictly while order status is 'pending' (enforced by State Machine).
     */
    public function cancel(Request $request, string $uuid, UpdateOrderStatusAction $action): JsonResponse
    {
        /** @var QrSession $session */
        $session = $request->attributes->get('qr_session');

        $order = RoomOrder::where('uuid', $uuid)
            ->where('room_id', $session->room_id)
            ->firstOrFail();

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $cancelledOrder = $action->execute(
            order: $order,
            nextStatus: OrderStatus::Cancelled,
            cancellationReason: $validated['reason'] ?? 'Cancelled by guest'
        );

        return response()->json([
            'message' => 'Your order has been cancelled and any folio charge has been voided.',
            'order' => new RoomOrderResource($cancelledOrder),
        ]);
    }

    /**
     * POST /api/ird/orders/{uuid}/tray-pickup
     */
    public function requestTrayPickup(Request $request, string $uuid, RequestTrayPickupAction $action): JsonResponse
    {
        /** @var QrSession $session */
        $session = $request->attributes->get('qr_session');

        $order = RoomOrder::where('uuid', $uuid)
            ->where('room_id', $session->room_id)
            ->firstOrFail();

        $updatedOrder = $action->execute($order);

        return response()->json([
            'message' => 'Our butler team has been notified to collect your dining tray.',
            'order' => new RoomOrderResource($updatedOrder),
        ]);
    }
}
