<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->char('session_token', 64)->unique();
            $table->string('pms_reservation_id', 80)->nullable();
            $table->string('guest_name', 150)->nullable();
            $table->string('guest_phone', 30)->nullable();
            $table->string('device_fingerprint', 255)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('language', 10)->default('en');
            $table->enum('status', ['active', 'expired', 'revoked', 'checked_out'])
                ->default('active');
            $table->timestamp('pin_verified_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'status']);
            $table->index('expires_at');
            $table->index('pms_reservation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_sessions');
    }
};
