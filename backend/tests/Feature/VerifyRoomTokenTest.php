<?php

namespace Tests\Feature;

use App\Enums\RoomStatus;
use App\Models\MenuItem;
use App\Models\Room;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VerifyRoomTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_rejects_requests_with_missing_or_invalid_token_or_mismatched_room_number(): void
    {
        $this->seed(DatabaseSeeder::class);

        $vipSuite = Room::where('room_number', 'PH-01')->firstOrFail();

        // Missing token -> 401
        $this->getJson('/api/v1/guest/menu')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'MISSING_ROOM_TOKEN');

        // Forged token -> 401
        $this->withHeaders([
            'X-Room-Number' => 'PH-01',
            'X-Room-Token' => str_repeat('a', 64),
        ])->getJson('/api/v1/guest/menu')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'INVALID_ROOM_TOKEN');

        // Valid token paired with wrong room_number -> 401
        $this->withHeaders([
            'X-Room-Number' => '1201',
            'X-Room-Token' => $vipSuite->session_token,
        ])->getJson('/api/v1/guest/menu')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'ROOM_NUMBER_MISMATCH');
    }

    public function test_immediately_blocks_previous_session_when_room_checks_out(): void
    {
        $this->seed(DatabaseSeeder::class);

        $suite = Room::where('room_number', '1201')->firstOrFail();
        $oldToken = $suite->session_token;

        // Valid while Occupied
        $this->withHeaders([
            'X-Room-Number' => '1201',
            'X-Room-Token' => $oldToken,
        ])->getJson('/api/v1/guest/menu')->assertOk();

        // Guest checks out in PMS
        $suite->checkOut();
        $this->assertEquals(RoomStatus::Vacant, $suite->fresh()->status);

        // Old token is immediately rejected
        $this->withHeaders([
            'X-Room-Number' => '1201',
            'X-Room-Token' => $oldToken,
        ])->getJson('/api/v1/guest/menu')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'SESSION_INACTIVE');
    }

    public function test_enforces_pin_verification_and_rate_limits_bruteforce_attempts_before_order_placement(): void
    {
        $this->seed(DatabaseSeeder::class);

        $suite = Room::where('room_number', 'PH-01')->firstOrFail();
        $wagyu = MenuItem::where('sku', 'IRD-SIG-001')->firstOrFail();

        $headers = [
            'X-Room-Number' => 'PH-01',
            'X-Room-Token' => $suite->session_token,
        ];

        $orderPayload = [
            'items' => [
                ['menu_item_id' => $wagyu->id, 'quantity' => 1],
            ],
            'payment_method' => 'room_folio',
        ];

        // 1. Order without PIN is blocked with 403 PIN_VERIFICATION_REQUIRED
        $this->withHeaders($headers)
            ->postJson('/api/v1/guest/orders', $orderPayload)
            ->assertForbidden()
            ->assertJsonPath('code', 'PIN_VERIFICATION_REQUIRED')
            ->assertJsonPath('pin_required', true);

        // 2. Wrong PIN returns 422 INVALID_ROOM_PIN with remaining attempts
        for ($i = 1; $i <= 5; $i++) {
            $this->withHeaders($headers)
                ->postJson('/api/v1/guest/orders', [...$orderPayload, 'pin_code' => '0000'])
                ->assertUnprocessable()
                ->assertJsonPath('code', 'INVALID_ROOM_PIN');
        }

        // 3. 6th attempt triggers 429 rate-limit lockout
        $this->withHeaders($headers)
            ->postJson('/api/v1/guest/orders', [...$orderPayload, 'pin_code' => '8801'])
            ->assertStatus(429)
            ->assertJsonPath('code', 'PIN_TOO_MANY_ATTEMPTS');
    }

    public function test_allows_order_placement_without_pin_when_room_has_optional_pin_mode(): void
    {
        $this->seed(DatabaseSeeder::class);

        $villa = Room::where('room_number', 'VILLA-04')->firstOrFail();
        $wagyu = MenuItem::where('sku', 'IRD-SIG-001')->firstOrFail();

        $this->assertFalse($villa->pin_required);

        $this->withHeaders([
            'X-Room-Number' => 'VILLA-04',
            'X-Room-Token' => $villa->session_token,
        ])->postJson('/api/v1/guest/orders', [
            'items' => [
                ['menu_item_id' => $wagyu->id, 'quantity' => 1],
            ],
            'payment_method' => 'room_folio',
        ])->assertCreated();
    }
}
