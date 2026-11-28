<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pms_folio_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_order_id')->constrained('room_orders')->cascadeOnDelete();
            $table->foreignId('room_id')->constrained('rooms')->restrictOnDelete();
            $table->foreignId('initiated_by_user_id')->nullable()->constrained('users')->nullOnDelete();

            $table->char('idempotency_key', 64)->unique();
            $table->string('pms_provider', 50)->default('opera_cloud');
            $table->string('pms_reservation_id', 80);
            $table->string('pms_folio_number', 80)->nullable();
            $table->string('pms_transaction_id', 120)->nullable();

            $table->enum('action_type', ['charge', 'void', 'refund', 'adjustment'])
                ->default('charge');
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('USD');

            $table->enum('status', ['pending', 'processing', 'success', 'failed', 'manual_review'])
                ->default('pending');
            $table->unsignedTinyInteger('attempt_count')->default(0);
            $table->unsignedSmallInteger('http_status_code')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamp('posted_at')->nullable();
            $table->timestamp('next_retry_at')->nullable();
            $table->timestamps();

            $table->index(['room_order_id', 'action_type', 'status']);
            $table->index(['status', 'next_retry_at']);
            $table->index('pms_transaction_id');
            $table->index('pms_reservation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pms_folio_logs');
    }
};
