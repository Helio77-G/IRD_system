<?php

namespace App\Actions\Order;

use App\Enums\OrderStatus;
use App\Events\OrderStatusUpdated;
use App\Models\MenuItem;
use App\Models\RoomOrder;
use App\Models\User;
use App\Services\Pms\PmsFolioService;
use App\Services\TelegramNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class UpdateOrderStatusAction
{
    public function __construct(
        protected PmsFolioService $pmsFolioService,
        protected TelegramNotificationService $telegramService,
    ) {}

    /**
     * Transition an order through the strict State Machine:
     * pending -> accepted -> cooking -> ready -> delivered
     * (cancelled is ONLY permitted while pending).
     */
    public function execute(
        RoomOrder $order,
        OrderStatus $nextStatus,
        ?User $actor = null,
        ?string $cancellationReason = null,
        bool $syncTelegramMessage = true
    ): RoomOrder {
        [$updatedOrder, $previousStatus] = DB::transaction(function () use ($order, $nextStatus, $actor, $cancellationReason): array {
            /** @var RoomOrder $lockedOrder */
            $lockedOrder = RoomOrder::with(['room', 'items', 'pmsFolioLogs'])
                ->lockForUpdate()
                ->findOrFail($order->id);

            $currentStatus = $lockedOrder->status;

            if (! $currentStatus->canTransitionTo($nextStatus)) {
                $allowed = collect($currentStatus->allowedNextStatuses())
                    ->map(fn (OrderStatus $s) => $s->value)
                    ->implode(', ');

                $hint = $allowed !== ''
                    ? "Allowed next status(es): {$allowed}."
                    : 'This order is already in a terminal state.';

                throw ValidationException::withMessages([
                    'status' => [
                        "Invalid status transition from '{$currentStatus->value}' to '{$nextStatus->value}'. {$hint}",
                    ],
                ]);
            }

            $updates = ['status' => $nextStatus];

            match ($nextStatus) {
                OrderStatus::Accepted => $updates['accepted_at'] = now(),
                OrderStatus::Cooking => $updates['cooking_at'] = now(),
                OrderStatus::Ready => $updates['ready_at'] = now(),
                OrderStatus::Delivered => $updates['delivered_at'] = now(),
                OrderStatus::Cancelled => [
                    $updates['cancelled_at'] = now(),
                    $updates['cancellation_reason'] = $cancellationReason ?: 'Cancelled while pending',
                ],
                default => null,
            };

            if ($actor) {
                if ($nextStatus === OrderStatus::Cooking && ! $lockedOrder->assigned_chef_id) {
                    $updates['assigned_chef_id'] = $actor->id;
                }
                if ($nextStatus === OrderStatus::Delivered && ! $lockedOrder->assigned_butler_id) {
                    $updates['assigned_butler_id'] = $actor->id;
                }
            }

            $lockedOrder->update($updates);

            // Sync line-item statuses cleanly
            $itemStatus = match ($nextStatus) {
                OrderStatus::Cooking => 'preparing',
                OrderStatus::Ready, OrderStatus::Delivered => 'ready',
                OrderStatus::Cancelled => 'cancelled',
                default => null,
            };

            if ($itemStatus !== null) {
                $lockedOrder->items()->update(['item_status' => $itemStatus]);
            }

            // Restore inventory & void PMS folio charge when cancelled while pending
            if ($nextStatus === OrderStatus::Cancelled) {
                $this->restoreInventory($lockedOrder);
                if ($lockedOrder->payment_method->postsToPmsFolio()) {
                    $this->pmsFolioService->voidOrderCharge($lockedOrder, $actor?->id);
                }
            }

            return [$lockedOrder->refresh()->load(['room', 'items', 'pmsFolioLogs']), $currentStatus->value];
        });

        // Broadcast OrderStatusUpdated in real-time to KDS, Butler, and Guest Tracker
        try {
            OrderStatusUpdated::dispatch($updatedOrder, $previousStatus);
        } catch (\Throwable $e) {
            Log::info('[OrderStatusUpdated] Reverb broadcast skipped (socket offline)', ['error' => $e->getMessage()]);
        }

        // Sync live Telegram Group message buttons & status badge
        if ($syncTelegramMessage && $updatedOrder->telegram_message_id) {
            $this->telegramService->updateOrderStatusMessage($updatedOrder);
        }

        return $updatedOrder;
    }

    protected function restoreInventory(RoomOrder $order): void
    {
        foreach ($order->items as $orderItem) {
            if (! $orderItem->menu_item_id) {
                continue;
            }

            $menuItem = MenuItem::lockForUpdate()->find($orderItem->menu_item_id);
            if ($menuItem && $menuItem->stock_quantity !== null) {
                $restored = $menuItem->stock_quantity + $orderItem->quantity;
                $menuItem->update([
                    'stock_quantity' => $restored,
                    'is_sold_out' => false,
                    'is_available' => true,
                ]);
            }
        }
    }
}
