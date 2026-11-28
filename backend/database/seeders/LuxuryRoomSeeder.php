<?php

namespace Database\Seeders;

use App\Enums\RoomStatus;
use App\Models\Room;
use Illuminate\Database\Seeder;

class LuxuryRoomSeeder extends Seeder
{
    public function run(): void
    {
        $penthouse = Room::updateOrCreate(
            ['room_number' => 'PH-01'],
            [
                'pms_room_id' => 'OPERA-PH01',
                'floor' => 'Penthouse',
                'wing' => 'Royal Tower',
                'room_type' => 'Imperial Penthouse Suite',
                'status' => RoomStatus::Vacant,
                'ird_enabled' => true,
            ]
        );
        $penthouse->checkIn(
            guestName: 'Mr. Alexander Vance',
            reservationId: 'RES-2026-88401',
            guestPhone: '+1-310-555-8801',
            pinCode: '8801',
            pinRequired: true,
            isVip: true
        );

        $oceanSuite = Room::updateOrCreate(
            ['room_number' => '1201'],
            [
                'pms_room_id' => 'OPERA-1201',
                'floor' => '12',
                'wing' => 'Ocean Wing',
                'room_type' => 'Grand Ocean Suite',
                'status' => RoomStatus::Vacant,
                'ird_enabled' => true,
            ]
        );
        $oceanSuite->checkIn(
            guestName: 'Ms. Clara Sterling',
            reservationId: 'RES-2026-88412',
            guestPhone: '+44-20-7946-1201',
            pinCode: '1201',
            pinRequired: true,
            isVip: false
        );

        // Vacant suite to verify unauthorized / non-checked-in room blocking
        Room::updateOrCreate(
            ['room_number' => '1202'],
            [
                'pms_room_id' => 'OPERA-1202',
                'floor' => '12',
                'wing' => 'Ocean Wing',
                'room_type' => 'Deluxe King Suite',
                'status' => RoomStatus::Vacant,
                'session_token' => null,
                'pin_code' => null,
                'pin_required' => false,
                'is_vip' => false,
                'current_guest_name' => null,
                'current_guest_phone' => null,
                'current_reservation_id' => null,
                'checked_in_at' => null,
                'ird_enabled' => true,
            ]
        );

        // VIP Villa with optional PIN (pin_required = false for seamless VIP trust mode)
        $poolVilla = Room::updateOrCreate(
            ['room_number' => 'VILLA-04'],
            [
                'pms_room_id' => 'OPERA-V04',
                'floor' => 'Ground',
                'wing' => 'Sanctuary Gardens',
                'room_type' => 'Private Pool Villa',
                'status' => RoomStatus::Vacant,
                'ird_enabled' => true,
            ]
        );
        $poolVilla->checkIn(
            guestName: 'Lady Sophia Kensington',
            reservationId: 'RES-2026-88429',
            guestPhone: '+65-9123-4004',
            pinCode: '4004',
            pinRequired: false,
            isVip: true
        );
    }
}
