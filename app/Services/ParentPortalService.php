<?php

namespace App\Services;

use App\Models\ParentAccount;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ParentPortalService
{
    public const ACTIVE_STUDENT_SESSION_KEY = 'portal_parent_student_id';
    protected const PORTAL_STUDENTS_CACHE_SECONDS = 30;

    /**
     * @var array<string,\Illuminate\Support\Collection<int,\App\Models\Student>>
     */
    protected array $studentsForUserCache = [];

    /**
     * @var array<string,\Illuminate\Support\Collection<int,\App\Models\Student>>
     */
    protected array $studentsForParentEmailCache = [];

    public function normalizeEmail(?string $email): ?string
    {
        $normalized = trim(mb_strtolower((string) $email));

        return $normalized === '' ? null : mb_substr($normalized, 0, 255);
    }

    public function studentsForUser(?ParentAccount $user): Collection
    {
        if (!$user?->isParent()) {
            return collect();
        }

        $email = $this->normalizeEmail($user->email);

        if (!$email) {
            return collect();
        }

        if (array_key_exists($email, $this->studentsForUserCache)) {
            return $this->studentsForUserCache[$email];
        }

        return $this->studentsForUserCache[$email] = Cache::remember(
            $this->studentsForUserCacheKey($email),
            now()->addSeconds(self::PORTAL_STUDENTS_CACHE_SECONDS),
            fn () => $this->queryStudentsForUser($email)
        );
    }

    public function resolveActiveStudent(?ParentAccount $user, ?int $preferredStudentId = null): ?Student
    {
        $students = $this->studentsForUser($user);

        if ($students->isEmpty()) {
            return null;
        }

        if ($preferredStudentId) {
            $preferredStudent = $students->firstWhere('id', $preferredStudentId);

            if ($preferredStudent) {
                return $preferredStudent;
            }
        }

        return $students->first();
    }

    public function canAccessStudent(?ParentAccount $user, Student|int|null $student): bool
    {
        if (!$user?->isParent()) {
            return false;
        }

        $studentId = $student instanceof Student ? (int) $student->id : (is_numeric($student) ? (int) $student : null);

        if (!$studentId) {
            return false;
        }

        return $this->studentsForUser($user)->contains(fn (Student $item) => (int) $item->id === $studentId);
    }

    public function forgetStudentsForUser(?ParentAccount $user): void
    {
        $this->forgetStudentsForEmail($user?->email);
    }

    public function forgetStudentsForEmail(?string $email): void
    {
        $normalizedEmail = $this->normalizeEmail($email);

        if (!$normalizedEmail) {
            return;
        }

        unset($this->studentsForUserCache[$normalizedEmail], $this->studentsForParentEmailCache[$normalizedEmail]);

        Cache::forget($this->studentsForUserCacheKey($normalizedEmail));
        Cache::forget($this->studentsForParentEmailCacheKey($normalizedEmail));
    }

    public function syncParentUsersForEmails(array $emails): void
    {
        if (!Schema::hasTable('parent_accounts')) {
            return;
        }

        collect($emails)
            ->map(fn ($email) => $this->normalizeEmail($email))
            ->filter()
            ->unique()
            ->each(fn (string $email) => $this->syncParentUserForEmail($email));
    }

    public function parentPasswordMatches(?ParentAccount $user, string $password): bool
    {
        $password = trim($password);

        if (!$user || $password === '') {
            return false;
        }

        if (Hash::check($password, (string) $user->password)) {
            return true;
        }

        $defaultCandidates = $this->defaultPasswordCandidatesForUser($user);

        if ($defaultCandidates->isEmpty() || !$defaultCandidates->contains($password)) {
            return false;
        }

        return $defaultCandidates->contains(
            fn (string $candidate) => Hash::check($candidate, (string) $user->password)
        );
    }

    public function syncParentUserForEmail(?string $parentEmail): ?ParentAccount
    {
        if (!Schema::hasTable('parent_accounts')) {
            return null;
        }

        $normalizedEmail = $this->normalizeEmail($parentEmail);

        if (!$normalizedEmail) {
            return null;
        }

        $this->forgetStudentsForEmail($normalizedEmail);

        if (!$this->shouldManageParentEmail($normalizedEmail)) {
            ParentAccount::query()
                ->where('email', $normalizedEmail)
                ->first()?->delete();

            return null;
        }

        if (User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_ACCOUNTANT])
            ->where('email', $normalizedEmail)
            ->exists()) {
            return null;
        }

        $students = $this->studentsForParentEmail($normalizedEmail);
        $existingUser = ParentAccount::query()
            ->where('email', $normalizedEmail)
            ->first();

        if ($students->isEmpty()) {
            $existingUser?->delete();

            return null;
        }

        $parentName = $students
            ->pluck('parent_name')
            ->map(fn ($value) => trim((string) $value))
            ->first(fn ($value) => $value !== '');
        $fallbackStudent = $students->first();
        $user = $existingUser ?: new ParentAccount();

        $user->forceFill([
            'name' => $parentName ?: 'Phụ huynh ' . trim((string) ($fallbackStudent?->fullname ?? '')),
            'email' => $normalizedEmail,
        ]);

        if (!$existingUser) {
            $user->password = Hash::make($this->resolveDefaultPassword($fallbackStudent));
        }

        $user->save();

        return $user;
    }

    public function shouldManageParentEmail(?string $email): bool
    {
        $normalizedEmail = $this->normalizeEmail($email);

        if (!$normalizedEmail) {
            return false;
        }

        return !str_ends_with($normalizedEmail, '.local');
    }

    public function defaultPasswordCandidatesForUser(?ParentAccount $user): Collection
    {
        if (!$user?->isParent()) {
            return collect();
        }

        return $this->defaultPasswordCandidatesForEmail($user->email);
    }

    public function defaultPasswordCandidatesForEmail(?string $email): Collection
    {
        $normalizedEmail = $this->normalizeEmail($email);

        if (!$normalizedEmail) {
            return collect();
        }

        return $this->studentsForParentEmail($normalizedEmail)
            ->map(fn (Student $student) => $this->resolveDefaultPassword($student))
            ->filter(fn (string $candidate) => trim($candidate) !== '')
            ->unique()
            ->values();
    }

    public function resolveDefaultPassword(?Student $student): string
    {
        $phoneDigits = preg_replace('/\D+/', '', (string) ($student?->parent_phone ?? '')) ?? '';

        if (mb_strlen($phoneDigits) >= 6) {
            return $phoneDigits;
        }

        $studentCode = trim((string) ($student?->student_code ?? ''));

        return $studentCode !== '' ? $studentCode : Str::random(12);
    }

    protected function studentsForParentEmail(string $normalizedEmail): Collection
    {
        if (array_key_exists($normalizedEmail, $this->studentsForParentEmailCache)) {
            return $this->studentsForParentEmailCache[$normalizedEmail];
        }

        return $this->studentsForParentEmailCache[$normalizedEmail] = Cache::remember(
            $this->studentsForParentEmailCacheKey($normalizedEmail),
            now()->addSeconds(self::PORTAL_STUDENTS_CACHE_SECONDS),
            fn () => $this->queryStudentsForParentEmail($normalizedEmail)
        );
    }

    protected function queryStudentsForUser(string $email): Collection
    {
        return Student::query()
            ->select([
                'id',
                'student_code',
                'fullname',
                'birthdate',
                'gender',
                'email',
                'phone',
                'class_name',
                'grade',
                'school_level',
                'cohort',
                'parent_name',
                'parent_phone',
                'parent_email',
                'address',
                'avatar',
                'status',
                'enrollment_status',
                'tuition_policy',
                'tuition_exemption_category',
                'tuition_discount_percent',
                'tuition_discount_amount',
                'tuition_policy_note',
                'updated_at',
            ])
            ->where('status', true)
            ->where('parent_email', $email)
            ->orderBy('school_level')
            ->orderBy('grade')
            ->orderBy('class_name')
            ->orderBy('fullname')
            ->get();
    }

    protected function queryStudentsForParentEmail(string $normalizedEmail): Collection
    {
        return Student::query()
            ->select([
                'id',
                'student_code',
                'fullname',
                'parent_email',
                'parent_name',
                'parent_phone',
            ])
            ->where('parent_email', $normalizedEmail)
            ->orderBy('fullname')
            ->get();
    }

    protected function studentsForUserCacheKey(string $email): string
    {
        return 'parent-portal:students-for-user:' . sha1($email);
    }

    protected function studentsForParentEmailCacheKey(string $email): string
    {
        return 'parent-portal:students-for-parent-email:' . sha1($email);
    }
}
