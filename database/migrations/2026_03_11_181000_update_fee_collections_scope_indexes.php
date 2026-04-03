<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->index('school_year_id', 'fee_collections_school_year_id_idx');
            $table->index('fee_type_id', 'fee_collections_fee_type_id_idx');
            $table->dropUnique('fee_collection_unique');
            $table->index(['school_year_id', 'fee_type_id', 'semester', 'grade'], 'fee_collection_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->dropIndex('fee_collection_scope_idx');
            $table->dropIndex('fee_collections_school_year_id_idx');
            $table->dropIndex('fee_collections_fee_type_id_idx');
            $table->unique(['school_year_id', 'fee_type_id', 'grade'], 'fee_collection_unique');
        });
    }
};
