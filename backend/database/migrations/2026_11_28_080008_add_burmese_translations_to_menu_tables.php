<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_categories', function (Blueprint $table) {
            $table->string('name_my', 160)->nullable()->after('name');
            $table->text('description_my')->nullable()->after('description');
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->string('name_my', 200)->nullable()->after('name');
            $table->string('short_description_my', 400)->nullable()->after('short_description');
            $table->text('description_my')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('menu_categories', function (Blueprint $table) {
            $table->dropColumn(['name_my', 'description_my']);
        });

        Schema::table('menu_items', function (Blueprint $table) {
            $table->dropColumn(['name_my', 'short_description_my', 'description_my']);
        });
    }
};
