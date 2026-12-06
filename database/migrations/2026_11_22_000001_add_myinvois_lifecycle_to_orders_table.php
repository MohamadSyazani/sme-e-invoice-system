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

        if (Schema::hasColumn('orders', 'lhdn_status')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('lhdn_status', 30)->default('PENDING_CONSOLIDATION')->change();
            });
        }

        if (! Schema::hasColumn('orders', 'document_type_code')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('document_type_code', 4)->default('01')->after('invoice_type');
            });
        }

        if (! Schema::hasColumn('orders', 'lhdn_uuid')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('lhdn_uuid', 64)->nullable()->index()->after('lhdn_uin');
            });
        }

        if (! Schema::hasColumn('orders', 'lhdn_long_id')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('lhdn_long_id', 120)->nullable()->after('lhdn_uuid');
            });
        }

        if (! Schema::hasColumn('orders', 'lhdn_validated_at')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->timestamp('lhdn_validated_at')->nullable()->after('lhdn_long_id');
            });
        }

        if (! Schema::hasColumn('orders', 'lhdn_cancelled_at')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->timestamp('lhdn_cancelled_at')->nullable()->after('lhdn_validated_at');
            });
        }

        if (! Schema::hasColumn('orders', 'cancellation_reason')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->text('cancellation_reason')->nullable()->after('lhdn_cancelled_at');
            });
        }

        if (! Schema::hasColumn('orders', 'lhdn_errors')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->json('lhdn_errors')->nullable()->after('cancellation_reason');
            });
        }

        if (! Schema::hasColumn('orders', 'claim_token')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->string('claim_token', 64)->nullable()->unique()->after('lhdn_errors');
            });
        }

        if (! Schema::hasColumn('orders', 'is_paperless')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->boolean('is_paperless')->default(true)->after('claim_token');
            });
        }

        if (! Schema::hasColumn('orders', 'telegram_dispatched_at')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->timestamp('telegram_dispatched_at')->nullable()->after('is_paperless');
            });
        }

        if (! Schema::hasColumn('orders', 'telegram_dispatch_count')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->unsignedInteger('telegram_dispatch_count')->default(0)->after('telegram_dispatched_at');
            });
        }

        if (! Schema::hasColumn('orders', 'pdf_download_count')) {
            Schema::table('orders', function (Blueprint $table): void {
                $table->unsignedInteger('pdf_download_count')->default(0)->after('telegram_dispatch_count');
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

        $columns = [
            'pdf_download_count',
            'telegram_dispatch_count',
            'telegram_dispatched_at',
            'is_paperless',
            'claim_token',
            'lhdn_errors',
            'cancellation_reason',
            'lhdn_cancelled_at',
            'lhdn_validated_at',
            'lhdn_long_id',
            'lhdn_uuid',
            'document_type_code',
        ];

        foreach ($columns as $column) {
            if (Schema::hasColumn('orders', $column)) {
                Schema::table('orders', function (Blueprint $table) use ($column): void {
                    if ($column === 'lhdn_uuid') {
                        $table->dropIndex(['lhdn_uuid']);
                    } elseif ($column === 'claim_token') {
                        $table->dropUnique(['claim_token']);
                    }
                    $table->dropColumn($column);
                });
            }
        }
    }
};
