<?php

use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('locale', 10)->nullable();
            $table->string('theme', 20)->nullable();
            $table->string('avatar')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        $staffEmails = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_ACCOUNTANT])
            ->pluck('email')
            ->map(fn ($email) => trim(mb_strtolower((string) $email)))
            ->filter()
            ->unique()
            ->values()
            ->all();

        Student::query()
            ->whereNotNull('parent_email')
            ->orderBy('fullname')
            ->get()
            ->groupBy(fn (Student $student) => trim(mb_strtolower((string) $student->parent_email)))
            ->each(function ($students, string $email) use ($staffEmails) {
                if ($email === '' || str_ends_with($email, '.local') || in_array($email, $staffEmails, true)) {
                    return;
                }

                $existingParentUser = User::query()
                    ->where('role', User::ROLE_PARENT)
                    ->whereRaw('LOWER(email) = ?', [$email])
                    ->first();

                $fallbackStudent = $students->first();
                $parentName = $students
                    ->pluck('parent_name')
                    ->map(fn ($value) => trim((string) $value))
                    ->first(fn ($value) => $value !== '');

                DB::table('parent_accounts')->updateOrInsert(
                    ['email' => $email],
                    [
                        'name' => $existingParentUser?->name ?: ($parentName ?: 'Phụ huynh ' . trim((string) ($fallbackStudent?->fullname ?? ''))),
                        'locale' => $existingParentUser?->locale,
                        'theme' => $existingParentUser?->theme,
                        'avatar' => $existingParentUser?->avatar,
                        'email_verified_at' => $existingParentUser?->email_verified_at,
                        'password' => $existingParentUser?->password ?: Hash::make($this->resolveDefaultPassword($fallbackStudent)),
                        'remember_token' => $existingParentUser?->remember_token,
                        'created_at' => $existingParentUser?->created_at ?: now(),
                        'updated_at' => now(),
                    ]
                );
            });

        User::query()
            ->whereIn('role', [User::ROLE_PARENT, User::ROLE_STUDENT])
            ->delete();
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_accounts');
    }

    private function resolveDefaultPassword(?Student $student): string
    {
        $phoneDigits = preg_replace('/\D+/', '', (string) ($student?->parent_phone ?? '')) ?? '';

        if (mb_strlen($phoneDigits) >= 6) {
            return $phoneDigits;
        }

        $studentCode = trim((string) ($student?->student_code ?? ''));

        return $studentCode !== '' ? $studentCode : bin2hex(random_bytes(6));
    }
};
