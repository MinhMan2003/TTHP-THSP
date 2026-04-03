<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'payments_status_created_at_idx');
            $table->index(['student_fee_id', 'status'], 'payments_student_fee_status_idx');
            $table->index('transaction_id', 'payments_transaction_id_idx');
            $table->index('paid_at', 'payments_paid_at_idx');
        });

        Schema::table('student_fees', function (Blueprint $table) {
            $table->index('status', 'student_fees_status_idx');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->index(['status', 'school_level', 'grade', 'class_name'], 'students_status_level_grade_class_idx');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex('students_status_level_grade_class_idx');
        });

        Schema::table('student_fees', function (Blueprint $table) {
            $table->dropIndex('student_fees_status_idx');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex('payments_status_created_at_idx');
            $table->dropIndex('payments_student_fee_status_idx');
            $table->dropIndex('payments_transaction_id_idx');
            $table->dropIndex('payments_paid_at_idx');
        });
    }
};
