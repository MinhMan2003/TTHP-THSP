<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->foreignId('student_id')->nullable()->after('semester')->constrained()->nullOnDelete();
            $table->index(['student_id', 'school_year_id', 'fee_type_id'], 'fee_collection_student_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->dropIndex('fee_collection_student_scope_idx');
            $table->dropConstrainedForeignId('student_id');
        });
    }
};
