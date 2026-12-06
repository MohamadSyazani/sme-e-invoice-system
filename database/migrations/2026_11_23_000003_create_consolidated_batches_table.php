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
        if (! Schema::hasTable('consolidated_batches')) {
            Schema::create('consolidated_batches', function (Blueprint $table): void {
                $table->id();
                $table->string('batch_period', 7)->index();
                $table->string('batch_uin', 64)->unique();
                $table->string('lhdn_uuid', 64)->nullable()->index();
                $table->string('lhdn_long_id', 120)->nullable();
                $table->string('buyer_tin', 20)->default('EI00000000010');
                $table->string('classification_code', 10)->default('004');
                $table->unsignedInteger('receipt_count')->default(0);
                $table->decimal('total_subtotal', 12, 2)->default(0.00);
                $table->decimal('total_tax', 12, 2)->default(0.00);
                $table->decimal('total_grand', 12, 2)->default(0.00);
                $table->string('status', 20)->default('VALID');
                $table->unsignedBigInteger('submitted_by')->nullable();
                $table->timestamp('submitted_at')->nullable();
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
