<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->onDelete('cascade');
            $table->string('receipt_number')->unique(); // Số biên lai
            $table->string('student_name'); // Tên học sinh tại thời điểm thanh toán
            $table->string('class_name'); // Lớp tại thời điểm thanh toán
            $table->string('school_year'); // Năm học
            $table->string('fee_type_name'); // Tên loại phí
            $table->decimal('amount', 12, 2); // Số tiền
            $table->date('payment_date'); // Ngày thanh toán
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_receipts');
    }
};
