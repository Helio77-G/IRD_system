<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\RoomOrder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramNotificationService
{
    /**
     * Send a formatted luxury order ticket with Inline Keyboard status buttons to the Telegram Group.
     */
    public function sendOrderCreatedNotification(RoomOrder $order): ?string
    {
        $order->loadMissing(['room', 'items', 'pmsFolioLogs']);

        $text = $this->formatOrderMessage($order);
        $replyMarkup = $this->buildInlineKeyboard($order);

        if (! $this->isConfigured()) {
            Log::info('[TelegramNotificationService] Simulated Telegram sendMessage (disabled in env)', [
                'order_number' => $order->order_number,
                'room_number' => $order->room?->room_number,
                'status' => $order->status->value,
            ]);

            return null;
        }

        $response = Http::timeout(10)->post($this->endpoint('sendMessage'), [
            'chat_id' => config('ird.telegram.kitchen_chat_id'),
            'text' => $text,
            'parse_mode' => 'HTML',
            'reply_markup' => $replyMarkup,
        ]);

        if ($response->successful()) {
            $messageId = (string) $response->json('result.message_id');
            if ($messageId !== '') {
                $order->forceFill(['telegram_message_id' => $messageId])->saveQuietly();

                return $messageId;
            }
        } else {
            Log::warning('[TelegramNotificationService] Telegram sendMessage failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
        }

        return null;
    }

    /**
     * Edit the existing Telegram Group ticket message when an order status changes.
     */
    public function updateOrderStatusMessage(RoomOrder $order, ?string $chatId = null, ?string $messageId = null): bool
    {
        $order->loadMissing(['room', 'items', 'pmsFolioLogs']);

        $targetChatId = $chatId ?: config('ird.telegram.kitchen_chat_id');
        $targetMessageId = $messageId ?: $order->telegram_message_id;

        if (! $this->isConfigured() || ! $targetChatId || ! $targetMessageId) {
            return false;
        }

        $payload = [
            'chat_id' => $targetChatId,
            'message_id' => (int) $targetMessageId,
            'text' => $this->formatOrderMessage($order),
            'parse_mode' => 'HTML',
        ];

        $keyboard = $this->buildInlineKeyboard($order);
        if (! empty($keyboard['inline_keyboard'])) {
            $payload['reply_markup'] = $keyboard;
        } else {
            $payload['reply_markup'] = ['inline_keyboard' => []];
        }

        $response = Http::timeout(10)->post($this->endpoint('editMessageText'), $payload);

        if (! $response->successful()) {
            Log::warning('[TelegramNotificationService] Telegram editMessageText failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            return false;
        }

        return true;
    }

    /**
     * Acknowledge an inline button press immediately in Telegram client UI.
     */
    public function answerCallbackQuery(string $callbackQueryId, string $text, bool $showAlert = false): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $response = Http::timeout(10)->post($this->endpoint('answerCallbackQuery'), [
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
            'show_alert' => $showAlert,
        ]);

        return $response->successful();
    }

    /**
     * Build formatted HTML message containing Room No, Items, Special Notes, and Financial Total.
     */
    public function formatOrderMessage(RoomOrder $order): string
    {
        $vipHeader = $order->is_vip ? "👑 <b>VIP SUITE PRIORITY</b>\n" : '';

        $statusIcon = match ($order->status) {
            OrderStatus::Pending => '🟡',
            OrderStatus::Accepted => '🔵',
            OrderStatus::Cooking => '🔥',
            OrderStatus::Ready => '🍽',
            OrderStatus::Delivered => '✅',
            OrderStatus::Cancelled => '❌',
        };

        $itemsBlock = $order->items->map(function ($item) use ($order) {
            $line = "• <b>{$item->quantity}x</b> ".e($item->item_name)." — {$order->currency} ".number_format((float) $item->line_total, 2);

            if (! empty($item->selected_modifiers)) {
                $mods = collect($item->selected_modifiers)->pluck('option')->implode(', ');
                $line .= "\n   <i>↳ ".e($mods).'</i>';
            }

            if (! empty($item->special_notes)) {
                $line .= "\n   <i>📝 ".e($item->special_notes).'</i>';
            }

            return $line;
        })->implode("\n");

        $allergySection = $order->allergy_notes
            ? "\n⚠️ <b>ALLERGIES:</b> ".e($order->allergy_notes)
            : '';

        $notesSection = $order->special_instructions
            ? "\n📝 <b>Special Notes:</b> ".e($order->special_instructions)
            : '';

        $folioSection = $order->payment_status->value === 'posted_to_pms'
            ? 'Posted to PMS Folio ✅'
            : strtoupper(str_replace('_', ' ', $order->payment_status->value));

        return "{$vipHeader}🛎 <b>IN-ROOM DINING ORDER</b>\n"
            ."━━━━━━━━━━━━━━━━━━\n"
            ."🏨 <b>Room No:</b> {$order->room?->room_number} ({$order->guest_name})\n"
            ."🔖 <b>Order:</b> <code>{$order->order_number}</code>\n"
            ."{$statusIcon} <b>Status:</b> ".strtoupper($order->status->label())."\n"
            ."👥 <b>Cutlery:</b> {$order->guest_count} guest(s)"
            ."{$allergySection}{$notesSection}\n\n"
            ."<b>📋 Items:</b>\n{$itemsBlock}\n\n"
            ."━━━━━━━━━━━━━━━━━━\n"
            ."Subtotal: {$order->currency} ".number_format((float) $order->subtotal, 2)."\n"
            ."Service ({$order->service_charge_rate}%): {$order->currency} ".number_format((float) $order->service_charge_amount, 2)."\n"
            ."Tax ({$order->tax_rate}%): {$order->currency} ".number_format((float) $order->tax_amount, 2)."\n"
            ."💰 <b>TOTAL: {$order->currency} ".number_format((float) $order->total_amount, 2)."</b>\n"
            ."💳 <b>Billing:</b> {$order->payment_method->value} ({$folioSection})";
    }

    /**
     * Build Telegram Inline Keyboard with [Accept], [Cooking], [Ready], [Delivered] callbacks.
     *
     * @return array{inline_keyboard: array<int, array<int, array{text: string, callback_data: string}>>}
     */
    public function buildInlineKeyboard(RoomOrder $order): array
    {
        if (in_array($order->status, [OrderStatus::Delivered, OrderStatus::Cancelled], true)) {
            return ['inline_keyboard' => []];
        }

        $uuid = $order->uuid;

        return [
            'inline_keyboard' => [
                [
                    [
                        'text' => $order->status === OrderStatus::Accepted ? '✓ Accept' : '✅ Accept',
                        'callback_data' => "ird_status:{$uuid}:accepted",
                    ],
                    [
                        'text' => $order->status === OrderStatus::Cooking ? '✓ Cooking' : '🔥 Cooking',
                        'callback_data' => "ird_status:{$uuid}:cooking",
                    ],
                ],
                [
                    [
                        'text' => $order->status === OrderStatus::Ready ? '✓ Ready' : '🍽 Ready',
                        'callback_data' => "ird_status:{$uuid}:ready",
                    ],
                    [
                        'text' => '🛎 Delivered',
                        'callback_data' => "ird_status:{$uuid}:delivered",
                    ],
                ],
            ],
        ];
    }

    protected function isConfigured(): bool
    {
        return (bool) config('ird.telegram.enabled')
            && ! empty(config('ird.telegram.bot_token'))
            && ! empty(config('ird.telegram.kitchen_chat_id'));
    }

    protected function endpoint(string $method): string
    {
        return sprintf('https://api.telegram.org/bot%s/%s', config('ird.telegram.bot_token'), $method);
    }
}
