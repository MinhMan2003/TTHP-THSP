<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('student_code', 20)->unique(); // Mã học sinh
            $table->string('fullname'); // Họ tên
            $table->date('birthdate')->nullable(); // Ngày sinh
            $table->string('gender')->nullable(); // Giới tính
            $table->string('class_name', 50); // Lớp
            $table->string('grade', 10); // Khối (10, 11, 12)
            $table->string('parent_name')->nullable(); // Tên phụ huynh
            $table->string('parent_phone', 20)->nullable(); // SĐT phụ huynh
            $table->string('address')->nullable(); // Địa chỉ
            $table->boolean('status')->default(true); // Trạng thái
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
