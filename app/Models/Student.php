<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use HasFactory;

    public const SCHOOL_LEVEL_LABELS = [
        'mam_non' => 'Mầm non',
        'tieu_hoc' => 'Tiểu học',
        'thcs' => 'THCS',
        'thpt' => 'THPT',
    ];

    protected $fillable = [
        'student_code',
        'fullname',
        'birthdate',
        'gender',
        'email',
        'parent_email',
        'phone',
        'class_name',
        'grade',
        'school_level',
        'cohort',
        'parent_name',
        'parent_phone',
        'portal_password',
        'address',
        'avatar',
        'status',
        'enrollment_status',
        'tuition_policy',
        'tuition_exemption_category',
        'tuition_discount_percent',
        'tuition_discount_amount',
        'tuition_policy_note',
    ];

    protected $casts = [
        'birthdate' => 'date',
        'status' => 'boolean',
        'tuition_discount_percent' => 'decimal:2',
        'tuition_discount_amount' => 'decimal:2',
    ];

    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function parentAccount(): BelongsTo
    {
        return $this->belongsTo(ParentAccount::class, 'parent_email', 'email');
    }

    public function getCurrentGradeAttribute()
    {
        return $this->grade;
    }

    public static function schoolLevelLabels(): array
    {
        $labels = trans('tuition_student_detail.school_levels');

        return is_array($labels) ? $labels : self::SCHOOL_LEVEL_LABELS;
    }

    public static function gradeOptionsBySchoolLevel(): array
    {
        return [
            'mam_non' => ['Mầm', 'Chồi', 'Lá'],
            'tieu_hoc' => ['1', '2', '3', '4', '5'],
            'thcs' => ['6', '7', '8', '9'],
            'thpt' => ['10', '11', '12'],
        ];
    }

    public static function allGradeOptions(): array
    {
        return collect(self::gradeOptionsBySchoolLevel())
            ->flatten()
            ->values()
            ->all();
    }

    public static function inferSchoolLevelFromGrade(?string $grade): ?string
    {
        $grade = trim((string) $grade);

        if ($grade === '') {
            return null;
        }

        foreach (self::gradeOptionsBySchoolLevel() as $schoolLevel => $grades) {
            if (in_array($grade, $grades, true)) {
                return $schoolLevel;
            }
        }

        return null;
    }

    public function getSchoolLevelLabelAttribute(): string
    {
        return self::schoolLevelLabels()[$this->school_level]
            ?? trans('tuition_student_detail.fallbacks.not_updated');
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status
            ? trans('tuition_student_detail.statuses.active')
            : trans('tuition_student_detail.statuses.inactive');
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (!$this->avatar) {
            return null;
        }

        $publicAvatarPath = public_path('storage/' . $this->avatar);
        $storageAvatarPath = storage_path('app/public/' . $this->avatar);

        if (!is_file($publicAvatarPath) && is_file($storageAvatarPath)) {
            $publicAvatarDirectory = dirname($publicAvatarPath);
            if (!is_dir($publicAvatarDirectory)) {
                mkdir($publicAvatarDirectory, 0775, true);
            }

            @copy($storageAvatarPath, $publicAvatarPath);
        }

        return asset('storage/' . $this->avatar);
    }

    public function getAvatarInitialsAttribute(): string
    {
        $words = preg_split('/\s+/u', trim((string) $this->fullname)) ?: [];
        $initials = '';

        foreach ($words as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return mb_substr($initials ?: 'HS', 0, 2);
    }

    public function getTuitionPolicyLabelAttribute(): string
    {
        return match ($this->tuition_policy) {
            'discount' => trans('tuition_student_detail.policies.labels.discount'),
            'scholarship' => trans('tuition_student_detail.policies.labels.scholarship'),
            'exempt' => trans('tuition_student_detail.policies.labels.exempt'),
            default => trans('tuition_student_detail.policies.labels.standard'),
        };
    }

    public function getTuitionPolicySummaryAttribute(): string
    {
        $category = filled($this->tuition_exemption_category) ? trim((string) $this->tuition_exemption_category) : null;
        $percent = (float) ($this->tuition_discount_percent ?? 0);
        $amount = (float) ($this->tuition_discount_amount ?? 0);

        return match ($this->tuition_policy) {
            'discount' => $this->buildDiscountSummary(
                trans('tuition_student_detail.policies.summary_prefixes.discount'),
                $category,
                $percent,
                $amount
            ),
            'scholarship' => $this->buildDiscountSummary(
                trans('tuition_student_detail.policies.summary_prefixes.scholarship'),
                $category,
                $percent,
                $amount
            ),
            'exempt' => $category
                ? trans('tuition_student_detail.policies.summaries.exempt_category', ['category' => $category])
                : trans('tuition_student_detail.policies.summaries.exempt'),
            default => trans('tuition_student_detail.policies.summaries.standard'),
        };
    }

    public function getEnrollmentStatusLabelAttribute(): string
    {
        return match ($this->enrollment_status) {
            'on_leave' => trans('tuition_student_detail.enrollment_statuses.on_leave'),
            'graduated' => trans('tuition_student_detail.enrollment_statuses.graduated'),
            'dropped_out' => trans('tuition_student_detail.enrollment_statuses.dropped_out'),
            default => trans('tuition_student_detail.enrollment_statuses.studying'),
        };
    }

    private function buildDiscountSummary(string $prefix, ?string $category, float $percent, float $amount): string
    {
        $parts = [$prefix];

        if ($category) {
            $parts[] = trans('tuition_student_detail.policies.summary_parts.category', ['category' => $category]);
        }

        if ($percent > 0) {
            $parts[] = trans('tuition_student_detail.policies.summary_parts.percent', [
                'percent' => rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.'),
            ]);
        }

        if ($amount > 0) {
            $parts[] = trans('tuition_student_detail.policies.summary_parts.amount', [
                'amount' => number_format($amount, 0, ',', '.') . 'đ',
            ]);
        }

        if (count($parts) === 1) {
            return $prefix . '.';
        }

        return implode(', ', $parts) . '.';
    }
}
