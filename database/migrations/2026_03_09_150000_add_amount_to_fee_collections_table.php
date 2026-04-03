<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->decimal('amount', 12, 2)->nullable()->after('semester');
        });

        DB::table('fee_collections')
            ->whereNull('amount')
            ->update([
                'amount' => DB::raw('(SELECT amount FROM fee_types WHERE fee_types.id = fee_collections.fee_type_id LIMIT 1)'),
            ]);
    }

    public function down(): void
    {
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->dropColumn('amount');
        });
    }
};
