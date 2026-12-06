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
        if (! Schema::hasTable('orders')) {
            return;
        }

        if (! Schema::hasColumn('orders', 'subtotal')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->decimal('subtotal', 12, 2)->default(0.00)->after('customer_id');
            });
        }

        if (! Schema::hasColumn('orders', 'discount_amount')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->decimal('discount_amount', 12, 2)->default(0.00)->after('subtotal');
            });
        }

        if (! Schema::hasColumn('orders', 'tax_amount')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->decimal('tax_amount', 12, 2)->default(0.00)->after('discount_amount');
            });
        }

        if (! Schema::hasColumn('orders', 'points_earned')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->unsignedInteger('points_earned')->default(0)->after('total_amount');
            });
        }

        if (! Schema::hasColumn('orders', 'points_redeemed')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->unsignedInteger('points_redeemed')->default(0)->after('points_earned');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('orders')) {
            return;
        }

        foreach (['points_redeemed', 'points_earned', 'tax_amount', 'discount_amount', 'subtotal'] as $column) {
            if (Schema::hasColumn('orders', $column)) {
                Schema::table('orders', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
