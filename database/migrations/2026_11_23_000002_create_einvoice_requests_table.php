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
        if (! Schema::hasTable('einvoice_requests')) {
            Schema::create('einvoice_requests', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('order_id')->index();
                $table->string('claim_token', 64)->index();
                $table->string('buyer_name', 150);
                $table->string('buyer_tin', 20);
                $table->string('id_type', 20);
                $table->string('id_value', 30);
                $table->string('buyer_email', 150)->nullable();
                $table->string('buyer_phone', 30)->nullable();
                $table->string('buyer_address', 255);
                $table->string('postcode', 10);
                $table->string('city', 100);
                $table->string('state_code', 5);
                $table->string('status', 20)->default('PENDING');
                $table->text('rejection_reason')->nullable();
                $table->unsignedBigInteger('processed_by')->nullable();
                $table->timestamp('processed_at')->nullable();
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
