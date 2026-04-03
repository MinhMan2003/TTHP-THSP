<?php

namespace App\Services;

use App\Models\Student;
use App\Models\StudentFee;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PaymentTransferContentService
{
    public function buildForStudentFees(Collection $studentFees, ?Student $primaryStudent = null, int $maxLength = 25): string
    {
        $fees = $studentFees
            ->filter(fn ($fee) => $fee instanceof StudentFee)
            ->values();

        $students = $fees
            ->map(fn (StudentFee $fee) => $fee->student)
            ->filter()
            ->unique(fn (Student $student) => $this->studentIdentityKey($student))
            ->values();

        if ($primaryStudent && !$students->contains(fn (Student $student) => $this->studentIdentityKey($student) === $this->studentIdentityKey($primaryStudent))) {
            $students->prepend($primaryStudent);
        }

        $studentCount = max($students->count(), $primaryStudent ? 1 : 0);
        $primaryToken = $this->resolvePrimaryStudentToken($students, $primaryStudent);
        $termToken = $this->resolveTermToken($fees);

        $description = $this->joinTokensWithinLimit(array_values(array_filter([
            'HP',
            $primaryToken,
            $studentCount > 1 ? $studentCount . 'HS' : null,
            $termToken,
        ])), $maxLength);

        if ($description !== '') {
            return $description;
        }

        $fallback = $this->joinTokensWithinLimit(array_values(array_filter([
            'HP',
            $primaryToken,
            $studentCount > 1 ? $studentCount . 'HS' : null,
        ])), $maxLength);

        return $fallback !== '' ? $fallback : 'HP';
    }

    protected function resolvePrimaryStudentToken(Collection $students, ?Student $primaryStudent = null): string
    {
        $candidate = $primaryStudent;

        if (!$candidate || !filled($candidate->student_code)) {
            $candidate = $students->first(fn (Student $student) => filled($student->student_code))
                ?: $primaryStudent
                ?: $students->first();
        }

        $studentCode = $this->normalizeAlphaNumericToken((string) ($candidate?->student_code ?? ''));

        if ($studentCode !== '') {
            return substr($studentCode, 0, 12);
        }

        if ($candidate?->id) {
            return 'HS' . $candidate->id;
        }

        return 'HS';
    }

    protected function resolveTermToken(Collection $fees): ?string
    {
        $semesters = $fees
            ->map(fn (StudentFee $fee) => trim((string) ($fee->feeCollection?->semester ?? '')))
            ->filter()
            ->unique()
            ->values();

        if ($semesters->count() !== 1) {
            return null;
        }

        $semester = (string) $semesters->first();

        if (preg_match('/^month_(1[0-2]|[1-9])$/', $semester, $matches) === 1) {
            return 'T' . (int) $matches[1];
        }

        return match ($semester) {
            '1' => 'HK1',
            '2' => 'HK2',
            default => 'CN',
        };
    }

    protected function normalizeAlphaNumericToken(string $value): string
    {
        return preg_replace('/[^A-Z0-9]/', '', Str::upper(Str::ascii($value))) ?? '';
    }

    protected function studentIdentityKey(Student $student): string
    {
        if ($student->id) {
            return 'id:' . $student->id;
        }

        $studentCode = $this->normalizeAlphaNumericToken((string) $student->student_code);

        if ($studentCode !== '') {
            return 'code:' . $studentCode;
        }

        return 'object:' . spl_object_hash($student);
    }

    protected function joinTokensWithinLimit(array $tokens, int $maxLength): string
    {
        $tokens = array_values(array_filter($tokens, fn ($token) => is_string($token) && $token !== ''));
        $current = '';

        foreach ($tokens as $token) {
            $candidate = $current === '' ? $token : $current . ' ' . $token;

            if (strlen($candidate) <= $maxLength) {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            return $current;
        }

        foreach ($tokens as $token) {
            if (strlen($token) <= $maxLength) {
                return $token;
            }
        }

        return '';
    }
}
