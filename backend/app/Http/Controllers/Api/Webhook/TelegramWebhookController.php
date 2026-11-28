<?php

namespace App\Http\Controllers\Api\Webhook;

use App\Actions\Order\UpdateOrderStatusAction;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\RoomOrder;
use App\Services\TelegramNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TelegramWebhookController extends Controller
{
    public function __construct(
        protected UpdateOrderStatusAction $updateOrderStatusAction,
        protected TelegramNotificationService $telegramService,
    ) {}

    /**
     * POST /api/telegram/webhook
     * Handle Telegram Inline Keyboard callbacks ([Accept], [Cooking], [Ready], [Delivered])
     * and transition room orders in real-time via the Order State Machine.
     */
    public function handle(Request $request): JsonResponse
    {
        $configuredSecret = config('ird.telegram.webhook_secret');
        if (! empty($configuredSecret)) {
            $providedSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');
            if (! hash_equals($configuredSecret, $providedSecret)) {
                return response()->json(['message' => 'Invalid Telegram webhook secret.'], 403);
            }
        }

        $callbackQuery = $request->input('callback_query');
        if (! is_array($callbackQuery)) {
            return response()->json(['ok' => true, 'ignored' => true]);
        }

        $callbackId = (string) ($callbackQuery['id'] ?? '');
        $callbackData = (string) ($callbackQuery['data'] ?? '');
        $chatId = isset($callbackQuery['message']['chat']['id'])
            ? (string) $callbackQuery['message']['chat']['id']
            : null;
        $messageId = isset($callbackQuery['message']['message_id'])
            ? (string) $callbackQuery['message']['message_id']
            : null;

        // Expected format: ird_status:{order_uuid}:{target_status}
        $parts = explode(':', $callbackData);
        if (count($parts) !== 3 || $parts[0] !== 'ird_status') {
            if ($callbackId !== '') {
                $this->telegramService->answerCallbackQuery($callbackId, 'Unsupported action.', true);
            }

            return response()->json(['ok' => true, 'handled' => false]);
        }

        [, $orderUuid, $targetStatusValue] = $parts;

        $nextStatus = OrderStatus::tryFrom($targetStatusValue);
        $order = RoomOrder::where('uuid', $orderUuid)->first();

        if (! $order || ! $nextStatus) {
            if ($callbackId !== '') {
                $this->telegramService->answerCallbackQuery($callbackId, 'Order or status not found.', true);
            }

            return response()->json(['ok' => true, 'handled' => false]);
        }

        try {
            $updatedOrder = $this->updateOrderStatusAction->execute(
                order: $order,
                nextStatus: $nextStatus,
                syncTelegramMessage: false // Updated directly below with exact webhook chat_id/message_id
            );

            $this->telegramService->updateOrderStatusMessage($updatedOrder, $chatId, $messageId);

            if ($callbackId !== '') {
                $this->telegramService->answerCallbackQuery(
                    $callbackId,
                    "Suite {$updatedOrder->room?->room_number} ({$updatedOrder->order_number}) -> {$updatedOrder->status->label()}"
                );
            }

            return response()->json([
                'ok' => true,
                'order_number' => $updatedOrder->order_number,
                'status' => $updatedOrder->status->value,
            ]);
        } catch (ValidationException $e) {
            $errorMsg = collect($e->errors())->flatten()->first() ?? 'Invalid status transition.';

            if ($callbackId !== '') {
                $this->telegramService->answerCallbackQuery($callbackId, $errorMsg, true);
            }

            // Return 200 OK to Telegram so it does not endlessly retry an out-of-order button click
            return response()->json([
                'ok' => true,
                'rejected' => true,
                'message' => $errorMsg,
            ]);
        }
    }
}
