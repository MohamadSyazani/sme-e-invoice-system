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
        if (! Schema::hasTable('order_items')) {
            return;
        }

        if (! Schema::hasColumn('order_items', 'lhdn_class_code')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->string('lhdn_class_code', 10)->nullable()->after('recorded_cost_price');
            });
        }

        if (! Schema::hasColumn('order_items', 'sst_rate')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->decimal('sst_rate', 5, 2)->default(0.00)->after('lhdn_class_code');
            });
        }

        if (! Schema::hasColumn('order_items', 'tax_amount')) {
            Schema::table('order_items', function (Blueprint $table): void {
                $table->decimal('tax_amount', 12, 2)->default(0.00)->after('sst_rate');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('order_items')) {
            return;
        }

        foreach (['tax_amount', 'sst_rate', 'lhdn_class_code'] as $column) {
            if (Schema::hasColumn('order_items', $column)) {
                Schema::table('order_items', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
