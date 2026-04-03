<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_fee_credit_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_student_fee_id')->constrained('student_fees');
            $table->foreignId('destination_student_fee_id')->constrained('student_fees');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 12, 2);
            $table->text('note')->nullable();
            $table->timestamp('transferred_at');
            $table->timestamps();

            $table->index(['source_student_fee_id', 'transferred_at'], 'student_fee_credit_transfers_source_idx');
            $table->index(['destination_student_fee_id', 'transferred_at'], 'student_fee_credit_transfers_dest_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_fee_credit_transfers');
    }
};
