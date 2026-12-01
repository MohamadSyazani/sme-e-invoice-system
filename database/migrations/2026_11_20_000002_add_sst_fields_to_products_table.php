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
            return;
        }

        if (! Schema::hasColumn('products', 'sst_type')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->enum('sst_type', ['NONE', 'SALES_TAX', 'EXEMPT'])
                    ->default('NONE')
                    ->after('lhdn_class_code');
            });
        }

        if (! Schema::hasColumn('products', 'sst_rate')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->decimal('sst_rate', 5, 2)
                    ->default(0.00)
                    ->after('sst_type');
            });
        }

        if (! Schema::hasColumn('products', 'sst_exemption_reason')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->string('sst_exemption_reason', 255)
                    ->nullable()
                    ->after('sst_rate');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('products')) {
            return;
        }

        foreach (['sst_exemption_reason', 'sst_rate', 'sst_type'] as $column) {
            if (Schema::hasColumn('products', $column)) {
                Schema::table('products', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
