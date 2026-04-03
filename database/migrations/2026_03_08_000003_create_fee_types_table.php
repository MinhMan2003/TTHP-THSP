<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_types', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Tên loại phí (VD: Học phí học kỳ 1, Phí bảo hiểm,...)
            $table->text('description')->nullable(); // Mô tả
            $table->decimal('amount', 12, 2); // Số tiền
            $table->boolean('is_active')->default(true); // Trạng thái
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_types');
    }
};
