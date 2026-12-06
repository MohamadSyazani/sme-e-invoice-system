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
        if (! Schema::hasTable('products')) {
            Schema::create('products', function (Blueprint $table): void {
                $table->id();
                $table->string('sku', 50)->unique();
                $table->string('name', 150);
                $table->string('category', 100)->default('General Hardware');
                $table->text('description')->nullable();
                $table->string('image_url')->nullable();
                $table->enum('unit_type', ['PIECE', 'BAG', 'KG', 'METER', 'BOX', 'TIN', 'ROLL', 'SET'])->default('PIECE');
                $table->string('lhdn_class_code', 10)->nullable()->default('022');
                $table->decimal('supplier_cost_price', 10, 2);
                $table->decimal('retail_selling_price', 10, 2);
                $table->integer('stock_quantity')->default(0);
                $table->integer('low_stock_threshold')->default(10);
                $table->enum('status', ['ACTIVE', 'ARCHIVED'])->default('ACTIVE');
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
