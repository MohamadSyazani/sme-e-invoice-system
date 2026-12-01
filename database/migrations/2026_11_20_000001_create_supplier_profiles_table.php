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
        if (! Schema::hasTable('supplier_profiles')) {
            Schema::create('supplier_profiles', function (Blueprint $table): void {
                $table->id();
                $table->string('company_name', 150);
                $table->string('lhdn_tin', 20);
                $table->string('brn_ssm', 30);
                $table->string('sst_reg_no', 35)->nullable();
                $table->string('msic_code', 5)->default('47520');
                $table->string('business_activity', 255);
                $table->string('address', 255);
                $table->string('postcode', 10);
                $table->string('city', 100);
                $table->string('state_code', 5)->default('05');
                $table->string('phone', 30);
                $table->string('email', 150);
                $table->decimal('default_sst_rate', 5, 2)->default(0.00);
                $table->decimal('einvoice_auto_threshold', 10, 2)->default(100.00);
                $table->boolean('simulate_validation_error')->default(false);
                $table->string('simulated_error_code', 60)->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally left blank to protect pre-existing shared database tables.
    }
};
