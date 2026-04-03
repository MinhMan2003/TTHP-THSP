<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_year_id')->constrained()->onDelete('cascade');
            $table->foreignId('fee_type_id')->constrained()->onDelete('cascade');
            $table->string('grade')->nullable(); // Khối áp dụng (10, 11, 12, hoặc null = tất cả)
            $table->string('semester')->nullable(); // Học kỳ (1, 2, cả năm)
            $table->date('due_date'); // Hạn nộp
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['school_year_id', 'fee_type_id', 'grade'], 'fee_collection_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_collections');
    }
};
