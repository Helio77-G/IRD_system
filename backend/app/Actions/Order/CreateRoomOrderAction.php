<?php

namespace App\Actions\Order;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\OrderPlaced;
use App\Jobs\SendTelegramOrderAlertJob;
use App\Models\MenuItem;
use App\Models\QrSession;
use App\Models\RoomOrder;
use App\Services\Pms\PmsFolioService;
use App\Services\PricingCalculatorService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class CreateRoomOrderAction
{
    public function __construct(
        protected PricingCalculatorService $pricingCalculator,
        protected PmsFolioService $pmsFolioService,
    ) {}

    /**
     * Validate menu items, compute totals server-side, persist order & items, and post PMS charge.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(QrSession $session, array $data): RoomOrder
    {
        $session->loadMissing('room');
        $room = $session->room;

        $menuItemIds = collect($data['items'])->pluck('menu_item_id')->unique()->all();
        $menuItems = MenuItem::whereIn('id', $menuItemIds)->get()->keyBy('id');

        $preparedLines = [];
        $maxPrepMinutes = 20;

        foreach ($data['items'] as $index => $lineInput) {
            /** @var MenuItem|null $menuItem */
            $menuItem = $menuItems->get($lineInput['menu_item_id']);

            if (! $menuItem || ! $menuItem->is_available) {
                throw ValidationException::withMessages([
                    "items.{$index}.menu_item_id" => ['One or more selected dishes are currently unavailable.'],
                ]);
            }

            $quantity = (int) $lineInput['quantity'];
            $selectedModifiers = $this->resolveVerifiedModifiers($menuItem, $lineInput['selected_modifiers'] ?? []);
            $modifiersTotal = round(
                array_reduce($selectedModifiers, fn (float $sum, array $mod) => $sum + $mod['price'], 0.0),
                2
            );

            $unitPrice = (float) $menuItem->price;
            $lineTotal = round(($unitPrice + $modifiersTotal) * $quantity, 2);

            $maxPrepMinutes = max($maxPrepMinutes, (int) $menuItem->preparation_time_minutes);

            $preparedLines[] = [
                'menu_item_id' => $menuItem->id,
                'item_name' => $menuItem->name,
                'pms_item_code' => $menuItem->pms_item_code,
                'kitchen_station' => $menuItem->kitchen_station->value,
                'unit_price' => $unitPrice,
                'modifiers_total' => $modifiersTotal,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
                'selected_modifiers' => $selectedModifiers,
                'special_notes' => $lineInput['special_notes'] ?? null,
                'item_status' => 'pending',
            ];
        }

        $tipAmount = (float) ($data['tip_amount'] ?? 0);
        $pricing = $this->pricingCalculator->calculate($preparedLines, $tipAmount);
        $paymentMethod = PaymentMethod::from($data['payment_method'] ?? PaymentMethod::RoomFolio->value);

        $order = DB::transaction(function () use ($session, $room, $data, $preparedLines, $pricing, $paymentMethod, $maxPrepMinutes): RoomOrder {
            $order = RoomOrder::create([
                'room_id' => $room->id,
                'qr_session_id' => $session->id,
                'pms_reservation_id' => $session->pms_reservation_id ?: $room->current_reservation_id,
                'guest_name' => $session->guest_name ?: $room->current_guest_name,
                'is_vip' => (bool) $room->is_vip,
                'status' => OrderStatus::Pending,
                'payment_method' => $paymentMethod,
                'payment_status' => PaymentStatus::Unpaid,
                'subtotal' => $pricing['subtotal'],
                'service_charge_rate' => $pricing['service_charge_rate'],
                'service_charge_amount' => $pricing['service_charge_amount'],
                'tax_rate' => $pricing['tax_rate'],
                'tax_amount' => $pricing['tax_amount'],
                'delivery_fee' => $pricing['delivery_fee'],
                'tip_amount' => $pricing['tip_amount'],
                'discount_amount' => $pricing['discount_amount'],
                'total_amount' => $pricing['total_amount'],
                'currency' => config('ird.currency', 'USD'),
                'guest_count' => (int) ($data['guest_count'] ?? 1),
                'special_instructions' => $data['special_instructions'] ?? null,
                'allergy_notes' => $data['allergy_notes'] ?? null,
                'scheduled_for' => $data['scheduled_for'] ?? null,
                'estimated_delivery_at' => now()->addMinutes($maxPrepMinutes + 10),
            ]);

            $order->items()->createMany($preparedLines);

            return $order;
        });

        $order->load(['room', 'items', 'pmsFolioLogs']);

        // Post charge to PMS folio when paying by room folio
        if ($order->payment_method === PaymentMethod::RoomFolio) {
            $this->pmsFolioService->postOrderCharge($order);
            $order->refresh()->load(['room', 'items', 'pmsFolioLogs']);
        }

        // Dispatch real-time Reverb event safely (never fail guest checkout if Reverb server isn't running locally)
        try {
            OrderPlaced::dispatch($order);
        } catch (\Throwable $e) {
            Log::info('[OrderPlaced] Reverb broadcast skipped (socket offline)', ['error' => $e->getMessage()]);
        }

        // Queue Telegram notification
        SendTelegramOrderAlertJob::dispatch($order);

        return $order;
    }

    /**
     * Match client-selected modifier labels against authoritative MenuItem modifier_groups prices.
     *
     * @param  array<int, array{group?: string, option?: string}>  $requestedModifiers
     * @return array<int, array{group: string, option: string, price: float}>
     */
    protected function resolveVerifiedModifiers(MenuItem $menuItem, array $requestedModifiers): array
    {
        $catalogGroups = collect($menuItem->modifier_groups ?? []);
        if ($catalogGroups->isEmpty() || empty($requestedModifiers)) {
            return [];
        }

        $verified = [];

        foreach ($requestedModifiers as $requested) {
            $groupName = $requested['group'] ?? '';
            $optionLabel = $requested['option'] ?? '';

            $matchedGroup = $catalogGroups->firstWhere('name', $groupName);
            if (! $matchedGroup) {
                continue;
            }

            $matchedOption = collect($matchedGroup['options'] ?? [])->firstWhere('label', $optionLabel);
            if (! $matchedOption) {
                continue;
            }

            $verified[] = [
                'group' => (string) $matchedGroup['name'],
                'option' => (string) $matchedOption['label'],
                'price' => round((float) ($matchedOption['price'] ?? 0), 2),
            ];
        }

        return $verified;
    }
}
