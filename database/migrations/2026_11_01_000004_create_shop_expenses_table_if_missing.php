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
        if (! Schema::hasTable('shop_expenses')) {
            Schema::create('shop_expenses', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('recorded_by')->constrained('users');
                $table->enum('category', ['RENT', 'UTILITIES', 'WAGES', 'TRANSPORT_FUEL', 'MAINTENANCE', 'OTHER']);
                $table->decimal('amount', 10, 2);
                $table->date('expense_date');
                $table->string('description', 255);
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally left blank to avoid dropping pre-existing shared database tables.
    }
};
