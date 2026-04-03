<?php

use App\Models\Student;
use App\Models\User;
use App\Services\ParentPortalService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Student::query()
            ->whereNotNull('parent_email')
            ->get(['id', 'parent_email'])
            ->each(function (Student $student) {
                $normalizedEmail = trim(mb_strtolower((string) $student->parent_email));

                if ($normalizedEmail !== '' && $normalizedEmail !== (string) $student->parent_email) {
                    $student->forceFill([
                        'parent_email' => $normalizedEmail,
                    ])->save();
                }
            });

        Schema::table('students', function (Blueprint $table) {
            $table->index('parent_email');
        });

        app(ParentPortalService::class)->syncParentUsersForEmails(
            Student::query()
                ->whereNotNull('parent_email')
                ->pluck('parent_email')
                ->all()
        );
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            $table->dropIndex(['parent_email']);
        });

        User::query()
            ->where('role', User::ROLE_PARENT)
            ->get()
            ->each(function (User $user) {
                if (!Student::query()->whereRaw('LOWER(parent_email) = ?', [trim(mb_strtolower((string) $user->email))])->exists()) {
                    $user->delete();
                }
            });
    }
};
