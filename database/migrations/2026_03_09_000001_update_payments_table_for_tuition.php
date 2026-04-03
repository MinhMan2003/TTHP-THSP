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
        Schema::table('payments', function (Blueprint $table) {
            // Thêm các cột mới cho tuition payment
            if (!Schema::hasColumn('payments', 'student_fee_id')) {
                $table->unsignedBigInteger('student_fee_id')->nullable()->after('id');
                $table->foreign('student_fee_id')->references('id')->on('student_fees')->onDelete('set null');
            }
            
            if (!Schema::hasColumn('payments', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('student_fee_id');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            }
            
            // Đổi enum status thành nullable để hỗ trợ nhiều trạng thái hơn
            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled', 'processing'])->default('pending')->change();
            
            // Thêm các cột bổ sung
            if (!Schema::hasColumn('payments', 'note')) {
                $table->text('note')->nullable()->after('payment_data');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['student_fee_id']);
            $table->dropForeign(['user_id']);
            $table->dropColumn(['student_fee_id', 'user_id', 'note']);
            
            // Đổi lại enum
            $table->enum('status', ['pending', 'completed', 'failed', 'cancelled'])->default('pending')->change();
        });
    }
};
