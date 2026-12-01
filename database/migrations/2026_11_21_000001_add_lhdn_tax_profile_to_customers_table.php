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
        if (! Schema::hasTable('customers')) {
            return;
        }

        if (! Schema::hasColumn('customers', 'lhdn_tin')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->string('lhdn_tin', 20)->nullable()->after('email');
            });
        }

        if (! Schema::hasColumn('customers', 'id_type')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->string('id_type', 20)->nullable()->after('lhdn_tin');
            });
        }

        if (! Schema::hasColumn('customers', 'id_value')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->string('id_value', 30)->nullable()->after('id_type');
            });
        }

        if (! Schema::hasColumn('customers', 'sst_reg_no')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->string('sst_reg_no', 35)->nullable()->after('id_value');
            });
        }

        if (! Schema::hasColumn('customers', 'address_line')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->string('address_line', 255)->nullable()->after('sst_reg_no');
            });
        }

        if (! Schema::hasColumn('customers', 'postcode')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->string('postcode', 10)->nullable()->after('address_line');
            });
        }

        if (! Schema::hasColumn('customers', 'city')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->string('city', 100)->nullable()->after('postcode');
            });
        }

        if (! Schema::hasColumn('customers', 'state_code')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->string('state_code', 5)->nullable()->after('city');
            });
        }

        if (! Schema::hasColumn('customers', 'status')) {
            Schema::table('customers', function (Blueprint $table): void {
                $table->string('status', 20)->default('ACTIVE')->after('loyalty_points');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('customers')) {
            return;
        }

        foreach (['status', 'state_code', 'city', 'postcode', 'address_line', 'sst_reg_no', 'id_value', 'id_type', 'lhdn_tin'] as $column) {
            if (Schema::hasColumn('customers', $column)) {
                Schema::table('customers', function (Blueprint $table) use ($column): void {
                    $table->dropColumn($column);
                });
            }
        }
    }
};
