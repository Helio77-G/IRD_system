<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Room;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestDiningFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_scan_occupied_room_qr_browse_menu_verify_pin_place_order_and_request_tray_pickup(): void
    {
        $this->seed(DatabaseSeeder::class);

        $vipSuite = Room::where('room_number', 'PH-01')->firstOrFail();
        $vacantSuite = Room::where('room_number', '1202')->firstOrFail();
        $wagyu = MenuItem::where('sku', 'IRD-SIG-001')->firstOrFail();

        // 1. Vacant room QR scan is rejected
        $this->postJson('/api/v1/guest/sessions/start', [
            'qr_secret_token' => $vacantSuite->qr_secret_token,
        ])->assertStatus(422);

        // 2. Occupied VIP suite QR scan issues active session token
        $sessionRes = $this->postJson('/api/v1/guest/sessions/start', [
            'qr_secret_token' => $vipSuite->qr_secret_token,
        ])->assertCreated();

        $sessionToken = $sessionRes->json('session.session_token');
        $this->assertNotEmpty($sessionToken);
        $this->assertEquals('PH-01', $sessionRes->json('session.room.room_number'));
        $this->assertTrue($sessionRes->json('session.room.pin_required'));

        $headers = [
            'X-Room-Number' => 'PH-01',
            'X-Room-Token' => $sessionToken,
        ];

        // 3. Switch session language to Burmese ('my') and browse menu with Burmese translations
        $this->withHeaders($headers)
            ->patchJson('/api/v1/guest/session/language', ['language' => 'my'])
            ->assertOk()
            ->assertJsonPath('session.language', 'my');

        $menuRes = $this->withHeaders($headers)
            ->getJson('/api/v1/guest/menu')
            ->assertOk();

        $categoryNames = collect($menuRes->json('categories'))->pluck('name')->all();
        $this->assertEquals(['Appetizers', 'Main Course', 'Beverages', 'Desserts'], $categoryNames);
        $this->assertEquals('အမြည်းဟင်းလျာများ', $menuRes->json('categories.0.name_my'));

        // 4. Place order with valid check-in PIN (8801) & verified modifiers ($145 + $35 = $180 subtotal)
        $orderRes = $this->withHeaders($headers)
            ->postJson('/api/v1/guest/orders', [
                'pin_code' => '8801',
                'items' => [
                    [
                        'menu_item_id' => $wagyu->id,
                        'quantity' => 1,
                        'selected_modifiers' => [
                            ['group' => 'Preferred Doneness', 'option' => 'Medium Rare (Chef Recommended)'],
                            ['group' => 'Luxury Enhancements', 'option' => 'Fresh Shaved Black Truffle (5g)'],
                        ],
                        'special_notes' => 'Sauce on the side',
                    ],
                ],
                'payment_method' => 'room_folio',
                'guest_count' => 2,
                'allergy_notes' => 'No shellfish',
                'special_instructions' => 'Setup on balcony terrace',
            ])
            ->assertCreated();

        $orderUuid = $orderRes->json('order.uuid');
        $this->assertEquals(180.0, (float) $orderRes->json('order.subtotal'));
        $this->assertEquals(18.0, (float) $orderRes->json('order.service_charge_amount'));
        $this->assertEquals(9.9, (float) $orderRes->json('order.tax_amount'));
        $this->assertEquals(207.9, (float) $orderRes->json('order.total_amount'));
        $this->assertEquals('posted_to_pms', $orderRes->json('order.payment_status'));
        $this->assertCount(1, $orderRes->json('order.pms_folio_logs'));

        // 5. Fetch live order & request tray pickup
        $this->withHeaders($headers)
            ->getJson("/api/v1/guest/orders/{$orderUuid}")
            ->assertOk()
            ->assertJsonPath('order.uuid', $orderUuid);

        $pickupRes = $this->withHeaders($headers)
            ->postJson("/api/v1/guest/orders/{$orderUuid}/tray-pickup")
            ->assertOk();

        $this->assertNotNull($pickupRes->json('order.tray_pickup_requested_at'));
    }
}
