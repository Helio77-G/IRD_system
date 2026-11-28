<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('menu_categories')->restrictOnDelete();
            $table->string('sku', 50)->nullable()->unique();
            $table->string('pms_item_code', 64)->nullable();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->string('short_description', 300)->nullable();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2);
            $table->char('currency', 3)->default('USD');
            $table->string('image_url', 500)->nullable();
            $table->unsignedSmallInteger('preparation_time_minutes')->default(20);
            $table->unsignedSmallInteger('calories')->nullable();
            $table->enum('kitchen_station', ['hot_kitchen', 'cold_larder', 'pastry', 'bar', 'sommelier'])
                ->default('hot_kitchen');
            $table->json('dietary_tags')->nullable();
            $table->json('allergens')->nullable();
            $table->json('modifier_groups')->nullable();
            $table->unsignedInteger('stock_quantity')->nullable(); // NULL = unlimited daily prep
            $table->boolean('is_sold_out')->default(false);        // Instant KDS 86 / sold-out flag
            $table->boolean('is_available')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_alcoholic')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'is_available', 'is_sold_out', 'sort_order'], 'menu_items_cat_avail_idx');
            $table->index(['kitchen_station', 'is_available']);
            $table->index('is_featured');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
