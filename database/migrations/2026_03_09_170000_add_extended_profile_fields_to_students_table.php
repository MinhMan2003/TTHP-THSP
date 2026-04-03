<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('email')->nullable()->unique()->after('gender');
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('cohort', 50)->nullable()->after('grade');
            $table->string('enrollment_status', 30)->default('studying')->after('status');
            $table->string('tuition_exemption_category')->nullable()->after('tuition_policy');
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropColumn([
                'email',
                'phone',
                'cohort',
                'enrollment_status',
                'tuition_exemption_category',
            ]);
        });
    }
};
