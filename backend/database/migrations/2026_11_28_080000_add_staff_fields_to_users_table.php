<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_code', 32)->nullable()->unique()->after('email');
            $table->string('telegram_chat_id', 64)->nullable()->after('employee_code');
            $table->boolean('is_active')->default(true)->after('telegram_chat_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['employee_code', 'telegram_chat_id', 'is_active']);
        });
    }
};
