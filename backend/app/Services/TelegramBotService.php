<?php

namespace App\Services;

use App\Models\RoomOrder;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramBotService
{
    public function sendNewOrderAlert(RoomOrder $order): ?string
    {
        $order->loadMissing(['room', 'items']);

        $vipBadge = $order->is_vip ? "👑 <b>VIP SUITE PRIORITY</b>\n" : '';
        $allergyLine = $order->allergy_notes
            ? "\n⚠️ <b>ALLERGIES:</b> ".e($order->allergy_notes)
            : '';

        $itemsText = $order->items
            ->map(fn ($item) => "• {$item->quantity}x ".e($item->item_name)." ({$order->currency} {$item->line_total})")
            ->implode("\n");

        $message = "{$vipBadge}🍽 <b>New In-Room Dining Order</b>\n"
            ."Order: <code>{$order->order_number}</code>\n"
            ."Suite: <b>{$order->room->room_number}</b> ({$order->guest_name})\n"
            ."Total: <b>{$order->currency} {$order->total_amount}</b> ({$order->payment_method->value})"
            ."{$allergyLine}\n\n"
            ."<b>Items:</b>\n{$itemsText}";

        if (! config('ird.telegram.enabled') || ! config('ird.telegram.bot_token') || ! config('ird.telegram.kitchen_chat_id')) {
            Log::info('[TelegramBotService] Simulated Telegram alert (disabled in env)', [
                'order_number' => $order->order_number,
                'suite' => $order->room->room_number,
            ]);

            return null;
        }

        $response = Http::timeout(10)->post(
            sprintf('https://api.telegram.org/bot%s/sendMessage', config('ird.telegram.bot_token')),
            [
                'chat_id' => config('ird.telegram.kitchen_chat_id'),
                'text' => $message,
                'parse_mode' => 'HTML',
            ]
        );

        if ($response->successful()) {
            return (string) $response->json('result.message_id');
        }

        Log::warning('[TelegramBotService] Failed to send Telegram message', [
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        return null;
    }
}
