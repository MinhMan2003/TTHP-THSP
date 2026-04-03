<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('users', 'recovery_email')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->string('recovery_email')->nullable()->unique()->after('email');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('users', 'recovery_email')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_recovery_email_unique');
            $table->dropColumn('recovery_email');
        });
    }
};
