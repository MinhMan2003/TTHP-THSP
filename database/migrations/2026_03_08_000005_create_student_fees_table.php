<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_fees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->onDelete('cascade');
            $table->foreignId('fee_collection_id')->constrained()->onDelete('cascade');
            $table->decimal('amount', 12, 2); // Số tiền phải đóng
            $table->decimal('paid_amount', 12, 2)->default(0); // Số tiền đã đóng
            $table->enum('status', ['unpaid', 'partial', 'paid'])->default('unpaid');
            $table->timestamps();

            $table->unique(['student_id', 'fee_collection_id'], 'student_fee_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_fees');
    }
};
