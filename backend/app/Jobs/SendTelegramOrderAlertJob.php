<?php

namespace App\Jobs;

use App\Models\RoomOrder;
use App\Services\TelegramNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendTelegramOrderAlertJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public RoomOrder $order) {}

    public function handle(TelegramNotificationService $telegramService): void
    {
        $telegramService->sendOrderCreatedNotification($this->order);
    }
}
