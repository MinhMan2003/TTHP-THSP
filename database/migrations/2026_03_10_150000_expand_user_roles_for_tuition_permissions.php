<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::table('users')
            ->whereIn('role', ['teacher', 'instructor'])
            ->update(['role' => 'accountant']);

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admin', 'accountant', 'parent', 'student') NOT NULL DEFAULT 'student'");
        }
    }

    public function down(): void
    {
        if (!Schema::hasColumn('users', 'role')) {
            return;
        }

        DB::table('users')
            ->whereIn('role', ['accountant', 'parent'])
            ->update(['role' => 'student']);

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE `users` MODIFY `role` ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student'");
        }
    }
};
