<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('room_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_order_id')->constrained('room_orders')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained('menu_items')->nullOnDelete();

            $table->string('item_name', 160);
            $table->string('pms_item_code', 64)->nullable();
            $table->string('kitchen_station', 40)->default('hot_kitchen');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('modifiers_total', 12, 2)->default(0.00);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('line_total', 12, 2);
            $table->json('selected_modifiers')->nullable();
            $table->string('special_notes', 300)->nullable();

            $table->enum('item_status', ['pending', 'preparing', 'ready', 'cancelled'])
                ->default('pending');

            $table->timestamps();

            $table->index(['room_order_id', 'kitchen_station']);
            $table->index('menu_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_order_items');
    }
};
