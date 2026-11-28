<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 32)->unique();
            $table->uuid('uuid')->unique();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->foreignId('qr_session_id')->nullable()->constrained('qr_sessions')->nullOnDelete();
            $table->foreignId('assigned_chef_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_butler_id')->nullable()->constrained('users')->nullOnDelete();

            $table->string('pms_reservation_id', 80)->nullable();
            $table->string('guest_name', 150)->nullable();
            $table->boolean('is_vip')->default(false);

            // Strict Phase 3 State Machine: pending -> accepted -> cooking -> ready -> delivered (+ cancelled while pending)
            $table->enum('status', [
                'pending',
                'accepted',
                'cooking',
                'ready',
                'delivered',
                'cancelled',
            ])->default('pending');

            $table->enum('payment_method', [
                'charge_to_room',
                'room_folio',
                'card_on_delivery',
                'cash_on_delivery',
                'complimentary',
            ])->default('charge_to_room');

            $table->enum('payment_status', [
                'unpaid',
                'posted_to_pms',
                'paid',
                'failed',
                'voided',
                'refunded',
            ])->default('unpaid');

            $table->decimal('subtotal', 12, 2);
            $table->decimal('service_charge_rate', 5, 2)->default(10.00);
            $table->decimal('service_charge_amount', 12, 2)->default(0.00);
            $table->decimal('tax_rate', 5, 2)->default(5.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('delivery_fee', 12, 2)->default(0.00);
            $table->decimal('tip_amount', 12, 2)->default(0.00);
            $table->decimal('discount_amount', 12, 2)->default(0.00);
            $table->decimal('total_amount', 12, 2);
            $table->char('currency', 3)->default('USD');

            $table->unsignedTinyInteger('guest_count')->default(1);
            $table->text('special_instructions')->nullable();
            $table->text('allergy_notes')->nullable();
            $table->timestamp('scheduled_for')->nullable();
            $table->timestamp('estimated_delivery_at')->nullable();

            // State machine timestamps
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('cooking_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('tray_pickup_requested_at')->nullable();
            $table->timestamp('tray_collected_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancellation_reason', 255)->nullable();

            // Telegram Bot message tracking for live inline button edits
            $table->string('telegram_message_id', 64)->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'created_at']);
            $table->index(['room_id', 'created_at']);
            $table->index('payment_status');
            $table->index('scheduled_for');
            $table->index('pms_reservation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_orders');
    }
};
