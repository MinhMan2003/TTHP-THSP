<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('students', 'portal_password')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('portal_password')->nullable()->after('parent_email');
            });
        }

        if (!Schema::hasColumn('students', 'school_level')) {
            Schema::table('students', function (Blueprint $table) {
                $table->enum('school_level', ['mam_non', 'tieu_hoc', 'thcs', 'thpt'])
                    ->nullable()
                    ->after('updated_at');
            });
        }

        if (!Schema::hasColumn('students', 'avatar')) {
            Schema::table('students', function (Blueprint $table) {
                $table->string('avatar')->nullable()->after('school_level');
            });
        }

        if (!Schema::hasIndex('students', 'students_school_level_index')) {
            Schema::table('students', function (Blueprint $table) {
                $table->index('school_level', 'students_school_level_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('students', 'students_school_level_index')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropIndex('students_school_level_index');
            });
        }

        Schema::table('students', function (Blueprint $table) {
            $columns = [];

            foreach (['portal_password', 'avatar', 'school_level'] as $column) {
                if (Schema::hasColumn('students', $column)) {
                    $columns[] = $column;
                }
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
