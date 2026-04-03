<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Sửa lỗi order_id doesn't have a default value
     */
    public function up(): void
    {
        // Kiểm tra và sửa cột order_id để cho phép NULL
        if (Schema::hasColumn('payments', 'order_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->unsignedBigInteger('order_id')->nullable()->change();
            });
        }
        
        // Thêm student_fee_id và user_id nếu chưa có
        if (!Schema::hasColumn('payments', 'student_fee_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->unsignedBigInteger('student_fee_id')->nullable()->after('id');
                $table->foreign('student_fee_id')->references('id')->on('student_fees')->onDelete('set null');
            });
        }
        
        if (!Schema::hasColumn('payments', 'user_id')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->unsignedBigInteger('user_id')->nullable()->after('student_fee_id');
                $table->foreign('user_id')->references('id')->on('users')->onDelete('set null');
            });
        }
        
        // Mở rộng status enum
        if (Schema::hasColumn('payments', 'status')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->enum('status', ['pending', 'completed', 'failed', 'cancelled', 'processing'])->default('pending')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Không cần reverse cho lần sửa này
    }
};
