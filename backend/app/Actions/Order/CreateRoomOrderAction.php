<?php

namespace App\Actions\Order;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Events\OrderCreated;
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
     * Atomically validate stock, calculate subtotal/service charge/tax, persist order & items,
     * and post charge to PMS Active Folio inside a single DB::transaction().
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(QrSession $session, array $data): RoomOrder
    {
        $session->loadMissing('room');
        $room = $session->room;
        $paymentMethod = PaymentMethod::from($data['payment_method'] ?? PaymentMethod::ChargeToRoom->value);

        $order = DB::transaction(function () use ($session, $room, $data, $paymentMethod): RoomOrder {
            $menuItemIds = collect($data['items'])->pluck('menu_item_id')->unique()->values()->all();

            // Lock menu item rows to prevent stock race conditions under concurrent orders
            $menuItems = MenuItem::whereIn('id', $menuItemIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $preparedLines = [];
            $maxPrepMinutes = 20;

            foreach ($data['items'] as $index => $lineInput) {
                /** @var MenuItem|null $menuItem */
                $menuItem = $menuItems->get($lineInput['menu_item_id']);
                $quantity = (int) $lineInput['quantity'];

                if (! $menuItem || ! $menuItem->hasSufficientStock($quantity)) {
                    $label = $menuItem ? $menuItem->name : 'Selected dish';

                    throw ValidationException::withMessages([
                        "items.{$index}.menu_item_id" => [
                            "{$label} is currently sold out or has insufficient stock available.",
                        ],
                    ]);
                }

                // Decrement stock if item tracks finite inventory
                if ($menuItem->stock_quantity !== null) {
                    $remaining = $menuItem->stock_quantity - $quantity;
                    $menuItem->update([
                        'stock_quantity' => $remaining,
                        'is_sold_out' => $remaining <= 0,
                        'is_available' => $remaining > 0,
                    ]);
                }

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
            $order->load(['room', 'items']);

            // Automatically post charge to guest's PMS Active Folio when paying via charge_to_room / room_folio
            if ($order->payment_method->postsToPmsFolio()) {
                $this->pmsFolioService->postOrderCharge($order);
            }

            return $order->refresh()->load(['room', 'items', 'pmsFolioLogs']);
        });

        // Broadcast OrderCreated event in real-time to KDS and Guest Order Tracker
        try {
            OrderCreated::dispatch($order);
        } catch (\Throwable $e) {
            Log::info('[OrderCreated] Reverb broadcast skipped (socket offline)', ['error' => $e->getMessage()]);
        }

        // Dispatch Telegram Group alert with Inline Keyboard buttons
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
