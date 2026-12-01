<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('customers') && ! Schema::hasColumn('customers', 'telegram_chat_id')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->string('telegram_chat_id', 100)->nullable()->after('email');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'telegram_chat_id')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->dropColumn('telegram_chat_id');
            });
        }
    }
};
