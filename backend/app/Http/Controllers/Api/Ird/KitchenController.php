<?php

namespace App\Http\Controllers\Api\Ird;

use App\Actions\Order\UpdateOrderStatusAction;
use App\Enums\OrderStatus;
use App\Events\MenuItemAvailabilityChanged;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kitchen\UpdateOrderStatusRequest;
use App\Http\Resources\MenuItemResource;
use App\Http\Resources\RoomOrderResource;
use App\Models\MenuItem;
use App\Models\RoomOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class KitchenController extends Controller
{
    /**
     * GET /api/ird/kitchen/orders
     * Return active kitchen queue ordered by VIP priority and oldest ticket first (FIFO).
     */
    public function index(Request $request): JsonResponse
    {
        $statusFilter = $request->query('status');

        $orders = RoomOrder::query()
            ->with(['room', 'items', 'pmsFolioLogs'])
            ->when(
                $statusFilter,
                fn ($query) => $query->where('status', $statusFilter),
                fn ($query) => $query->whereIn('status', [
                    OrderStatus::Pending->value,
                    OrderStatus::Accepted->value,
                    OrderStatus::Cooking->value,
                    OrderStatus::Ready->value,
                ])
            )
            ->orderByDesc('is_vip')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'orders' => RoomOrderResource::collection($orders),
        ]);
    }

    /**
     * PATCH /api/ird/kitchen/orders/{uuid}/status
     * Enforce Order State Machine: pending -> accepted -> cooking -> ready -> delivered (+ cancelled while pending).
     */
    public function updateStatus(
        UpdateOrderStatusRequest $request,
        string $uuid,
        UpdateOrderStatusAction $action
    ): JsonResponse {
        $order = RoomOrder::where('uuid', $uuid)->firstOrFail();
        $nextStatus = OrderStatus::from($request->validated('status'));

        $updatedOrder = $action->execute(
            order: $order,
            nextStatus: $nextStatus,
            actor: $request->user(),
            cancellationReason: $request->validated('cancellation_reason')
        );

        return response()->json([
            'message' => "Order status transitioned to {$updatedOrder->status->label()}.",
            'order' => new RoomOrderResource($updatedOrder),
        ]);
    }

    /**
     * PATCH /api/ird/kitchen/menu-items/{menuItem}/stock
     * Instant KDS 86 / Sold-Out toggle or finite stock count adjustment.
     */
    public function updateItemStock(Request $request, MenuItem $menuItem): JsonResponse
    {
        $validated = $request->validate([
            'is_sold_out' => ['sometimes', 'boolean'],
            'stock_quantity' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $isSoldOut = array_key_exists('is_sold_out', $validated)
            ? (bool) $validated['is_sold_out']
            : ($validated['stock_quantity'] !== null && $validated['stock_quantity'] <= 0);

        $updates = [
            'is_sold_out' => $isSoldOut,
            'is_available' => ! $isSoldOut,
        ];

        if (array_key_exists('stock_quantity', $validated)) {
            $updates['stock_quantity'] = $validated['stock_quantity'];
        }

        $menuItem->update($updates);

        try {
            MenuItemAvailabilityChanged::dispatch($menuItem->refresh());
        } catch (\Throwable $e) {
            Log::info('[MenuItemAvailabilityChanged] Reverb broadcast skipped', ['error' => $e->getMessage()]);
        }

        return response()->json([
            'message' => $isSoldOut
                ? "{$menuItem->name} marked as Sold Out."
                : "{$menuItem->name} is now available.",
            'item' => new MenuItemResource($menuItem->refresh()),
        ]);
    }
}
