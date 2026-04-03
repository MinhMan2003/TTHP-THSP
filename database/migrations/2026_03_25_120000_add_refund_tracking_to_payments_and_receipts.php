<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled', 'processing', 'refunded'])
                ->default('pending')
                ->change();

            if (!Schema::hasColumn('payments', 'refunded_at')) {
                $table->timestamp('refunded_at')->nullable()->after('paid_at');
            }

            if (!Schema::hasColumn('payments', 'refund_reason')) {
                $table->text('refund_reason')->nullable()->after('refunded_at');
            }
        });

        Schema::table('payment_receipts', function (Blueprint $table) {
            if (!Schema::hasColumn('payment_receipts', 'voided_at')) {
                $table->timestamp('voided_at')->nullable()->after('payment_date');
            }

            if (!Schema::hasColumn('payment_receipts', 'void_reason')) {
                $table->text('void_reason')->nullable()->after('voided_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payment_receipts', function (Blueprint $table) {
            if (Schema::hasColumn('payment_receipts', 'void_reason')) {
                $table->dropColumn('void_reason');
            }

            if (Schema::hasColumn('payment_receipts', 'voided_at')) {
                $table->dropColumn('voided_at');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'refund_reason')) {
                $table->dropColumn('refund_reason');
            }

            if (Schema::hasColumn('payments', 'refunded_at')) {
                $table->dropColumn('refunded_at');
            }

            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled', 'processing'])
                ->default('pending')
                ->change();
        });
    }
};
