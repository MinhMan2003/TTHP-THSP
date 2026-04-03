<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Stringable;

class AdminAuditLogger
{
    public function log(string $action, Model|array|null $subject = null, array $metadata = [], ?string $description = null): ?AdminAuditLog
    {
        $user = auth()->user();

        if (!$user instanceof User || !$user->canAccessAdminPanel()) {
            return null;
        }

        $subjectContext = $this->resolveSubjectContext($subject);
        $request = request();
        $payload = $this->sanitizeValue($metadata);

        return AdminAuditLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => $subjectContext['subject_type'],
            'subject_id' => $subjectContext['subject_id'],
            'subject_label' => $subjectContext['subject_label'],
            'description' => $description,
            'metadata' => $payload === [] ? null : $payload,
            'ip_address' => $request?->ip(),
            'user_agent' => filled($request?->userAgent())
                ? Str::limit((string) $request->userAgent(), 65535, '')
                : null,
        ]);
    }

    protected function resolveSubjectContext(Model|array|null $subject): array
    {
        if ($subject instanceof Model) {
            return [
                'subject_type' => class_basename($subject),
                'subject_id' => is_numeric($subject->getKey()) ? (int) $subject->getKey() : null,
                'subject_label' => $this->inferSubjectLabel($subject),
            ];
        }

        if (is_array($subject)) {
            return [
                'subject_type' => $subject['type'] ?? null,
                'subject_id' => isset($subject['id']) && is_numeric($subject['id'])
                    ? (int) $subject['id']
                    : null,
                'subject_label' => isset($subject['label']) && filled($subject['label'])
                    ? Str::limit((string) $subject['label'], 255, '')
                    : null,
            ];
        }

        return [
            'subject_type' => null,
            'subject_id' => null,
            'subject_label' => null,
        ];
    }

    protected function inferSubjectLabel(Model $subject): ?string
    {
        return match (class_basename($subject)) {
            'Student' => $this->buildStudentLabel($subject),
            'FeeCollection' => $this->buildFeeCollectionLabel($subject),
            'StudentFee' => $this->buildStudentFeeLabel($subject),
            'TuitionPayment' => $this->buildPaymentLabel($subject),
            'User' => $this->buildUserLabel($subject),
            default => Str::limit(class_basename($subject) . ' #' . $subject->getKey(), 255, ''),
        };
    }

    protected function buildStudentLabel(Model $subject): ?string
    {
        $code = trim((string) $subject->getAttribute('student_code'));
        $name = trim((string) $subject->getAttribute('fullname'));

        if ($code === '' && $name === '') {
            return Str::limit('Học sinh #' . $subject->getKey(), 255, '');
        }

        return Str::limit(trim($code . ' - ' . $name, ' -'), 255, '');
    }

    protected function buildFeeCollectionLabel(Model $subject): ?string
    {
        $label = trim((string) ($subject->getAttribute('display_name') ?? $subject->getAttribute('name')));

        return $label !== ''
            ? Str::limit($label, 255, '')
            : Str::limit('Đợt thu #' . $subject->getKey(), 255, '');
    }

    protected function buildStudentFeeLabel(Model $subject): ?string
    {
        $subject->loadMissing([
            'student:id,student_code,fullname',
            'feeCollection:id,name,fee_type_id',
            'feeCollection.feeType:id,name',
        ]);

        $studentCode = trim((string) $subject->student?->student_code);
        $studentName = trim((string) $subject->student?->fullname);
        $feeType = trim((string) $subject->feeCollection?->feeType?->name);
        $label = implode(' - ', array_filter([$studentCode ?: $studentName, $feeType]));

        return $label !== ''
            ? Str::limit($label, 255, '')
            : Str::limit('Khoản học phí #' . $subject->getKey(), 255, '');
    }

    protected function buildPaymentLabel(Model $subject): ?string
    {
        $subject->loadMissing([
            'studentFee.student:id,student_code,fullname',
        ]);

        $transactionId = trim((string) $subject->getAttribute('transaction_id'));
        $studentCode = trim((string) $subject->studentFee?->student?->student_code);
        $studentName = trim((string) $subject->studentFee?->student?->fullname);
        $label = implode(' - ', array_filter([
            $transactionId !== '' ? $transactionId : 'PAY-' . $subject->getKey(),
            $studentCode !== '' ? $studentCode : $studentName,
        ]));

        return Str::limit($label, 255, '');
    }

    protected function buildUserLabel(Model $subject): ?string
    {
        $name = trim((string) $subject->getAttribute('name'));
        $email = trim((string) $subject->getAttribute('email'));

        if ($name === '' && $email === '') {
            return Str::limit('Người dùng #' . $subject->getKey(), 255, '');
        }

        return Str::limit(trim($name . ' - ' . $email, ' -'), 255, '');
    }

    protected function sanitizeValue(mixed $value): mixed
    {
        if ($value instanceof Model) {
            return [
                'type' => class_basename($value),
                'id' => $value->getKey(),
                'label' => $this->inferSubjectLabel($value),
            ];
        }

        if ($value instanceof Collection) {
            return $this->sanitizeValue($value->all());
        }

        if ($value instanceof CarbonInterface) {
            return $value->toAtomString();
        }

        if ($value instanceof Stringable) {
            return (string) $value;
        }

        if (is_array($value)) {
            $sanitized = [];

            foreach ($value as $key => $item) {
                $sanitized[$key] = $this->sanitizeValue($item);
            }

            return $sanitized;
        }

        if (is_bool($value) || is_int($value) || is_float($value) || is_string($value) || $value === null) {
            return $value;
        }

        return Str::limit((string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1000, '');
    }
}
