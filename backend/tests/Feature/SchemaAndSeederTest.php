<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PmsFolioAction;
use App\Enums\QrSessionStatus;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\PmsFolioLog;
use App\Models\QrSession;
use App\Models\Room;
use App\Models\RoomOrder;
use App\Models\RoomOrderItem;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_health_endpoint_returns_json(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()
            ->assertJsonStructure(['status', 'hotel', 'currency', 'timestamp'])
            ->assertJson(['status' => 'ok']);
    }

    public function test_all_seven_ird_tables_seed_and_relate_properly(): void
    {
        $this->seed(DatabaseSeeder::class);

        $room = Room::where('room_number', 'PH-01')->firstOrFail();
        $chef = User::where('email', 'kitchen@aureliahotel.com')->firstOrFail();
        $butler = User::where('email', 'butler@aureliahotel.com')->firstOrFail();
        $item = MenuItem::where('sku', 'IRD-SIG-001')->firstOrFail();

        $this->assertTrue($room->is_vip);
        $this->assertEquals(64, strlen($room->qr_secret_token));
        $this->assertTrue($chef->hasRole('kitchen'));
        $this->assertInstanceOf(MenuCategory::class, $item->category);

        $session = QrSession::create([
            'room_id' => $room->id,
            'pms_reservation_id' => $room->current_reservation_id,
            'guest_name' => $room->current_guest_name,
            'status' => QrSessionStatus::Active,
            'expires_at' => now()->addHours(24),
        ]);

        $order = RoomOrder::create([
            'room_id' => $room->id,
            'qr_session_id' => $session->id,
            'assigned_chef_id' => $chef->id,
            'assigned_butler_id' => $butler->id,
            'pms_reservation_id' => $room->current_reservation_id,
            'guest_name' => $room->current_guest_name,
            'is_vip' => $room->is_vip,
            'status' => OrderStatus::Pending,
            'payment_method' => PaymentMethod::RoomFolio,
            'payment_status' => PaymentStatus::Unpaid,
            'subtotal' => 180.00,
            'service_charge_rate' => 10.00,
            'service_charge_amount' => 18.00,
            'tax_rate' => 5.00,
            'tax_amount' => 9.90,
            'total_amount' => 207.90,
            'currency' => 'USD',
        ]);

        RoomOrderItem::create([
            'room_order_id' => $order->id,
            'menu_item_id' => $item->id,
            'item_name' => $item->name,
            'pms_item_code' => $item->pms_item_code,
            'kitchen_station' => $item->kitchen_station->value,
            'unit_price' => 145.00,
            'modifiers_total' => 35.00,
            'quantity' => 1,
            'line_total' => 180.00,
            'selected_modifiers' => [['group' => 'Luxury Enhancements', 'option' => 'Fresh Shaved Black Truffle', 'price' => 35]],
        ]);

        PmsFolioLog::create([
            'room_order_id' => $order->id,
            'room_id' => $room->id,
            'idempotency_key' => hash('sha256', 'order-'.$order->id.'-charge'),
            'pms_provider' => 'mock_pms',
            'pms_reservation_id' => $room->current_reservation_id,
            'action_type' => PmsFolioAction::Charge,
            'amount' => $order->total_amount,
            'currency' => 'USD',
            'status' => 'success',
            'attempt_count' => 1,
            'http_status_code' => 200,
            'posted_at' => now(),
        ]);

        $order->refresh()->load(['room', 'qrSession', 'assignedChef', 'assignedButler', 'items.menuItem', 'pmsFolioLogs']);

        $this->assertEquals('PH-01', $order->room->room_number);
        $this->assertEquals($session->id, $order->qrSession->id);
        $this->assertCount(1, $order->items);
        $this->assertCount(1, $order->pmsFolioLogs);
        $this->assertEquals('207.90', $order->total_amount);

        // Verify VerifyQrSession middleware works end-to-end
        $this->withHeader('X-QR-Session-Token', $session->session_token)
            ->getJson('/api/v1/guest/session')
            ->assertOk()
            ->assertJsonPath('session.room.room_number', 'PH-01');
    }
}
