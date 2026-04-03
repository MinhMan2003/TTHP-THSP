<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if ($this->hasStudentsEmailUniqueIndex()) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropUnique('students_email_unique');
            });
        }
    }

    public function down(): void
    {
        if (! $this->hasStudentsEmailUniqueIndex()) {
            Schema::table('students', function (Blueprint $table) {
                $table->unique('email');
            });
        }
    }

    private function hasStudentsEmailUniqueIndex(): bool
    {
        if (! Schema::hasTable('students')) {
            return false;
        }

        $driver = DB::getDriverName();

        if ($driver === 'mysql') {
            $indexes = DB::select("SHOW INDEX FROM students WHERE Key_name = 'students_email_unique'");

            return ! empty($indexes);
        }

        if ($driver === 'sqlite') {
            $indexes = DB::select("PRAGMA index_list('students')");

            return collect($indexes)->contains(fn ($index) => ($index->name ?? null) === 'students_email_unique');
        }

        return false;
    }
};
