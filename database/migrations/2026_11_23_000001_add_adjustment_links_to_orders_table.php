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

        if (! Schema::hasColumn('orders', 'original_order_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->unsignedBigInteger('original_order_id')->nullable()->index()->after('document_type_code');
            });
        }

        if (! Schema::hasColumn('orders', 'original_lhdn_uuid')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('original_lhdn_uuid', 64)->nullable()->index()->after('original_order_id');
            });
        }

        if (! Schema::hasColumn('orders', 'adjustment_reason')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->text('adjustment_reason')->nullable()->after('original_lhdn_uuid');
            });
        }

        if (! Schema::hasColumn('orders', 'consolidated_batch_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->unsignedBigInteger('consolidated_batch_id')->nullable()->index()->after('adjustment_reason');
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

        foreach (['consolidated_batch_id', 'adjustment_reason', 'original_lhdn_uuid', 'original_order_id'] as $column) {
            if (Schema::hasColumn('orders', $column)) {
                Schema::table('orders', function (Blueprint $table) use ($column): void {
                    if (in_array($column, ['original_order_id', 'original_lhdn_uuid', 'consolidated_batch_id'], true)) {
                        $table->dropIndex([$column]);
                    }
                    $table->dropColumn($column);
                });
            }
        }
    }
};
