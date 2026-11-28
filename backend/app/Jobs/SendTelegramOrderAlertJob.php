<?php

namespace App\Jobs;

use App\Models\RoomOrder;
use App\Services\TelegramBotService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendTelegramOrderAlertJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public RoomOrder $order) {}

    public function handle(TelegramBotService $telegramBotService): void
    {
        $messageId = $telegramBotService->sendNewOrderAlert($this->order);

        if ($messageId) {
            $this->order->update(['telegram_message_id' => $messageId]);
        }
    }
}
