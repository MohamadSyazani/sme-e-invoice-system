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
        if (Schema::hasTable('failed_login_attempts')) {
            return;
        }

        $driver = Schema::getConnection()->getDriverName();
        $canLink = true;
        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $idType = strtolower((string) (collect(Schema::getColumns('users'))->firstWhere('name', 'id')['type'] ?? ''));
            $canLink = str_contains($idType, 'unsigned');
        }

        Schema::create('failed_login_attempts', function (Blueprint $table) use ($canLink): void {
            $table->id();
            $table->string('username');
            if ($canLink) {
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            } else {
                $table->unsignedBigInteger('user_id')->nullable()->index();
            }
            $table->string('reason', 20);
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('attempted_at')->useCurrent();

            $table->index('attempted_at');
            $table->index(['ip_address', 'attempted_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Intentionally left blank to protect shared audit data.
    }
};
