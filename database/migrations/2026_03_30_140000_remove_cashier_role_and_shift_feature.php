<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            DB::table('users')
                ->where('role', 'cashier')
                ->update(['role' => 'accountant']);

            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admin', 'accountant', 'parent', 'student') NOT NULL DEFAULT 'student'");
            }
        }

        if (Schema::hasTable('admin_audit_logs')) {
            DB::table('admin_audit_logs')
                ->where('action', 'cashier_shift.closed')
                ->orWhere('subject_type', 'CashierShiftClosure')
                ->delete();
        }

        Schema::dropIfExists('cashier_shift_closures');
    }

    public function down(): void
    {
        if (!Schema::hasTable('cashier_shift_closures')) {
            Schema::create('cashier_shift_closures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('closed_by_user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('started_at');
                $table->timestamp('closed_at');
                $table->unsignedInteger('cash_payment_count')->default(0);
                $table->decimal('cash_payment_total', 12, 2)->default(0);
                $table->unsignedInteger('payos_payment_count')->default(0);
                $table->decimal('payos_payment_total', 12, 2)->default(0);
                $table->unsignedInteger('refunded_count')->default(0);
                $table->decimal('refunded_total', 12, 2)->default(0);
                $table->unsignedInteger('adjustment_count')->default(0);
                $table->decimal('adjustment_net_total', 12, 2)->default(0);
                $table->unsignedInteger('credit_transfer_count')->default(0);
                $table->decimal('credit_transfer_total', 12, 2)->default(0);
                $table->unsignedInteger('receipts_count')->default(0);
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['user_id', 'closed_at'], 'cashier_shift_closures_user_closed_idx');
            });
        }

        if (Schema::hasTable('users') && DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admin', 'accountant', 'cashier', 'parent', 'student') NOT NULL DEFAULT 'student'");
        }
    }
};
