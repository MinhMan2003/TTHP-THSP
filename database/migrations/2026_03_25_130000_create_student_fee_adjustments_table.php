<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_fee_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_fee_id')->constrained('student_fees')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('adjustment_type', 20);
            $table->decimal('amount', 12, 2);
            $table->decimal('amount_delta', 12, 2);
            $table->decimal('previous_amount', 12, 2);
            $table->decimal('resulting_amount', 12, 2);
            $table->text('note')->nullable();
            $table->timestamp('applied_at');
            $table->timestamps();

            $table->index(['student_fee_id', 'applied_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_fee_adjustments');
    }
};
