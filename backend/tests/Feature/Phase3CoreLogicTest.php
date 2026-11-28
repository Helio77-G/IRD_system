<?php

namespace Tests\Feature;

use App\Events\MenuItemAvailabilityChanged;
use App\Events\OrderCreated;
use App\Events\OrderStatusUpdated;
use App\Models\MenuItem;
use App\Models\Room;
use App\Models\RoomOrder;
use App\Models\User;
use App\Services\TelegramNotificationService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase3CoreLogicTest extends TestCase
{
    use RefreshDatabase;

    public function test_get_ird_menu_returns_active_categories_and_is_sold_out_status(): void
    {
        $this->seed(DatabaseSeeder::class);

        $caviar = MenuItem::where('sku', 'IRD-APP-001')->firstOrFail();
        $caviar->update(['is_sold_out' => true, 'is_available' => false]);

        $response = $this->getJson('/api/ird/menu')->assertOk();

        $response->assertJsonStructure([
            'hotel' => ['name', 'currency', 'service_charge_rate', 'tax_rate'],
            'categories' => [
                '*' => [
                    'id',
                    'name',
                    'name_my',
                    'items' => [
                        '*' => ['id', 'name', 'price', 'is_sold_out', 'stock_quantity'],
                    ],
                ],
            ],
        ]);

        $firstItem = $response->json('categories.0.items.0');
        $this->assertTrue($firstItem['is_sold_out']);
    }

    public function test_post_ird_orders_validates_stock_posts_pms_folio_broadcasts_and_notifies_telegram(): void
    {
        $this->seed(DatabaseSeeder::class);
        Event::fake([OrderCreated::class]);

        config([
            'ird.telegram.enabled' => true,
            'ird.telegram.bot_token' => 'test-bot-token',
            'ird.telegram.kitchen_chat_id' => '-100999888777',
            'queue.default' => 'sync',
        ]);

        Http::fake([
            'https://api.telegram.org/bot*/sendMessage' => Http::response([
                'ok' => true,
                'result' => ['message_id' => 77441],
            ], 200),
        ]);

        $suite = Room::where('room_number', 'PH-01')->firstOrFail();
        $wagyu = MenuItem::where('sku', 'IRD-SIG-001')->firstOrFail();
        $wagyu->update(['stock_quantity' => 2, 'is_sold_out' => false, 'is_available' => true]);

        $headers = [
            'X-Room-Number' => 'PH-01',
            'X-Room-Token' => $suite->session_token,
        ];

        // Exceeding finite stock fails transaction cleanly (422)
        $this->withHeaders($headers)->postJson('/api/ird/orders', [
            'pin_code' => '8801',
            'payment_method' => 'charge_to_room',
            'items' => [
                ['menu_item_id' => $wagyu->id, 'quantity' => 3],
            ],
        ])->assertUnprocessable();

        $this->assertEquals(2, $wagyu->fresh()->stock_quantity);

        // Ordering exact remaining stock succeeds, marks item sold out, posts PMS folio, broadcasts OrderCreated & sends Telegram
        $res = $this->withHeaders($headers)->postJson('/api/ird/orders', [
            'pin_code' => '8801',
            'payment_method' => 'charge_to_room',
            'guest_count' => 2,
            'special_instructions' => 'Deliver on terrace',
            'items' => [
                ['menu_item_id' => $wagyu->id, 'quantity' => 2],
            ],
        ])->assertCreated();

        // Subtotal = 2 * 145 = 290, Service (10%) = 29.00, Tax (5% of 319) = 15.95, Total = 334.95
        $this->assertEquals(290.0, (float) $res->json('order.subtotal'));
        $this->assertEquals(29.0, (float) $res->json('order.service_charge_amount'));
        $this->assertEquals(15.95, (float) $res->json('order.tax_amount'));
        $this->assertEquals(334.95, (float) $res->json('order.total_amount'));
        $this->assertEquals('charge_to_room', $res->json('order.payment_method'));
        $this->assertEquals('posted_to_pms', $res->json('order.payment_status'));
        $this->assertCount(1, $res->json('order.pms_folio_logs'));

        // Stock decremented to 0 and auto-flagged sold out
        $wagyu->refresh();
        $this->assertEquals(0, $wagyu->stock_quantity);
        $this->assertTrue($wagyu->is_sold_out);

        // OrderCreated real-time event dispatched
        Event::assertDispatched(OrderCreated::class);

        // Telegram API called with Inline Keyboard buttons [Accept], [Cooking], [Ready], [Delivered]
        Http::assertSent(function ($request) {
            $body = $request->data();
            $buttons = collect($body['reply_markup']['inline_keyboard'] ?? [])
                ->flatten(1)
                ->pluck('text')
                ->implode(' ');

            return str_contains($request->url(), '/sendMessage')
                && str_contains($body['text'], 'PH-01')
                && str_contains($body['text'], 'Deliver on terrace')
                && str_contains($buttons, 'Accept')
                && str_contains($buttons, 'Cooking')
                && str_contains($buttons, 'Ready')
                && str_contains($buttons, 'Delivered');
        });

        $order = RoomOrder::where('uuid', $res->json('order.uuid'))->firstOrFail();
        $this->assertEquals('77441', $order->telegram_message_id);
    }

    public function test_order_state_machine_and_kitchen_controller_enforce_strict_transitions(): void
    {
        $this->seed(DatabaseSeeder::class);
        Event::fake([OrderStatusUpdated::class, MenuItemAvailabilityChanged::class]);

        $villa = Room::where('room_number', 'VILLA-04')->firstOrFail();
        $chef = User::where('email', 'kitchen@aureliahotel.com')->firstOrFail();
        $wagyu = MenuItem::where('sku', 'IRD-SIG-001')->firstOrFail();

        $guestHeaders = [
            'X-Room-Number' => 'VILLA-04',
            'X-Room-Token' => $villa->session_token,
        ];

        // Create two orders
        $order1Uuid = $this->withHeaders($guestHeaders)->postJson('/api/ird/orders', [
            'payment_method' => 'charge_to_room',
            'items' => [['menu_item_id' => $wagyu->id, 'quantity' => 1]],
        ])->assertCreated()->json('order.uuid');

        $order2Uuid = $this->withHeaders($guestHeaders)->postJson('/api/ird/orders', [
            'payment_method' => 'charge_to_room',
            'items' => [['menu_item_id' => $wagyu->id, 'quantity' => 1]],
        ])->assertCreated()->json('order.uuid');

        // Order 2 cancelled while pending -> ALLOWED, restores stock & voids PMS folio charge
        $stockBeforeCancel = $wagyu->fresh()->stock_quantity;
        $cancelRes = $this->withHeaders($guestHeaders)
            ->postJson("/api/ird/orders/{$order2Uuid}/cancel", ['reason' => 'Changed mind'])
            ->assertOk();

        $this->assertEquals('cancelled', $cancelRes->json('order.status'));
        $this->assertEquals('voided', $cancelRes->json('order.payment_status'));
        $this->assertEquals($stockBeforeCancel + 1, $wagyu->fresh()->stock_quantity);

        // Kitchen authenticates via Sanctum
        $loginRes = $this->postJson('/api/auth/login', [
            'email' => $chef->email,
            'password' => 'LuxuryIRD@2026',
        ])->assertOk();
        $chefToken = $loginRes->json('token');
        $kdsHeaders = ['Authorization' => "Bearer {$chefToken}"];

        // KDS sees active pending order1
        $this->withHeaders($kdsHeaders)->getJson('/api/ird/kitchen/orders')
            ->assertOk()
            ->assertJsonCount(1, 'orders');

        // Illegal jump: pending -> cooking (skipping accepted) rejected with 422
        $this->withHeaders($kdsHeaders)
            ->patchJson("/api/ird/kitchen/orders/{$order1Uuid}/status", ['status' => 'cooking'])
            ->assertUnprocessable();

        // Valid chain: pending -> accepted -> cooking -> ready -> delivered
        foreach (['accepted', 'cooking', 'ready', 'delivered'] as $next) {
            $this->withHeaders($kdsHeaders)
                ->patchJson("/api/ird/kitchen/orders/{$order1Uuid}/status", ['status' => $next])
                ->assertOk()
                ->assertJsonPath('order.status', $next);

            // Once accepted, cancelling is strictly forbidden (422)
            if ($next === 'accepted') {
                $this->withHeaders($guestHeaders)
                    ->postJson("/api/ird/orders/{$order1Uuid}/cancel")
                    ->assertUnprocessable();
            }
        }

        Event::assertDispatched(OrderStatusUpdated::class, 5);

        // KDS 86 / Sold Out toggle
        $this->withHeaders($kdsHeaders)
            ->patchJson("/api/ird/kitchen/menu-items/{$wagyu->id}/stock", ['is_sold_out' => true])
            ->assertOk()
            ->assertJsonPath('item.is_sold_out', true);

        Event::assertDispatched(MenuItemAvailabilityChanged::class);
    }

    public function test_telegram_webhook_updates_order_status_in_realtime_via_inline_callbacks(): void
    {
        $this->seed(DatabaseSeeder::class);
        Event::fake([OrderStatusUpdated::class]);

        config([
            'ird.telegram.enabled' => true,
            'ird.telegram.bot_token' => 'test-bot-token',
            'ird.telegram.kitchen_chat_id' => '-100999888777',
            'ird.telegram.webhook_secret' => 'super-secret-tg-token',
        ]);

        Http::fake([
            'https://api.telegram.org/bot*/editMessageText' => Http::response(['ok' => true], 200),
            'https://api.telegram.org/bot*/answerCallbackQuery' => Http::response(['ok' => true], 200),
        ]);

        $villa = Room::where('room_number', 'VILLA-04')->firstOrFail();
        $wagyu = MenuItem::where('sku', 'IRD-SIG-001')->firstOrFail();

        $orderUuid = $this->withHeaders([
            'X-Room-Number' => 'VILLA-04',
            'X-Room-Token' => $villa->session_token,
        ])->postJson('/api/ird/orders', [
            'payment_method' => 'charge_to_room',
            'items' => [['menu_item_id' => $wagyu->id, 'quantity' => 1]],
        ])->assertCreated()->json('order.uuid');

        // Wrong webhook secret is rejected (403)
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'wrong-secret')
            ->postJson('/api/telegram/webhook', [])
            ->assertForbidden();

        // Click [Accept] inline button via webhook
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'super-secret-tg-token')
            ->postJson('/api/telegram/webhook', [
                'callback_query' => [
                    'id' => 'cbq-101',
                    'data' => "ird_status:{$orderUuid}:accepted",
                    'message' => [
                        'message_id' => 9001,
                        'chat' => ['id' => -100999888777],
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'accepted');

        // Out-of-order click [Delivered] while accepted is gracefully rejected with alert & HTTP 200
        $this->withHeader('X-Telegram-Bot-Api-Secret-Token', 'super-secret-tg-token')
            ->postJson('/api/telegram/webhook', [
                'callback_query' => [
                    'id' => 'cbq-102',
                    'data' => "ird_status:{$orderUuid}:delivered",
                    'message' => [
                        'message_id' => 9001,
                        'chat' => ['id' => -100999888777],
                    ],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('rejected', true);

        Event::assertDispatched(OrderStatusUpdated::class, 1);

        Http::assertSent(fn ($req) => str_contains($req->url(), '/editMessageText'));
        Http::assertSent(fn ($req) => str_contains($req->url(), '/answerCallbackQuery'));

        // Verify TelegramNotificationService formatting directly
        $order = RoomOrder::with(['room', 'items'])->where('uuid', $orderUuid)->firstOrFail();
        $formatted = app(TelegramNotificationService::class)->formatOrderMessage($order);
        $this->assertStringContainsString('VILLA-04', $formatted);
        $this->assertStringContainsString('ACCEPTED', $formatted);
    }
}
