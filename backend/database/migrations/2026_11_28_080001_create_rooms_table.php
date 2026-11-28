<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_number', 20)->unique();
            $table->string('pms_room_id', 64)->nullable()->unique();
            $table->string('floor', 20)->nullable();
            $table->string('wing', 50)->nullable();
            $table->string('room_type', 80);

            // Static rotatable token printed on physical room QR stand
            $table->char('qr_secret_token', 64)->unique();

            // Dynamic session token generated upon PMS Guest Check-In (cleared on Check-Out)
            $table->char('session_token', 64)->nullable()->unique();

            // Hashed 4-digit check-in PIN or last 4 digits of guest phone number
            $table->string('pin_code', 255)->nullable();
            $table->boolean('pin_required')->default(false);

            $table->enum('status', ['vacant', 'occupied', 'maintenance', 'out_of_order'])
                ->default('vacant');
            $table->boolean('is_vip')->default(false);
            $table->string('current_guest_name', 150)->nullable();
            $table->string('current_guest_phone', 30)->nullable();
            $table->string('current_reservation_id', 80)->nullable();
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->boolean('ird_enabled')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'ird_enabled']);
            $table->index(['room_number', 'session_token']);
            $table->index('current_reservation_id');
            $table->index(['floor', 'room_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
