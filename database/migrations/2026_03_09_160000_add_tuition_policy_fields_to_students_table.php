<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('tuition_policy', 30)->default('standard')->after('status');
            $table->decimal('tuition_discount_percent', 5, 2)->default(0)->after('tuition_policy');
            $table->decimal('tuition_discount_amount', 12, 2)->default(0)->after('tuition_discount_percent');
            $table->text('tuition_policy_note')->nullable()->after('tuition_discount_amount');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'tuition_policy',
                'tuition_discount_percent',
                'tuition_discount_amount',
                'tuition_policy_note',
            ]);
        });
    }
};
