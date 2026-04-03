<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FeeCollection extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'school_year_id', 'fee_type_id', 'grade', 'semester', 'student_id', 'due_date', 'amount', 'is_active'];

    protected $casts = [
        'due_date' => 'date',
        'amount' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    public function getEffectiveAmountAttribute()
    {
        return $this->amount ?? $this->feeType?->amount ?? 0;
    }

    public function getSemesterLabelAttribute(): string
    {
        $monthNumber = $this->resolveMonthlyTermNumber();

        if ($monthNumber !== null) {
            return app()->getLocale() === 'en'
                ? 'Month ' . $monthNumber
                : 'Tháng ' . $monthNumber;
        }

        return filled($this->semester)
            ? trans('tuition_fee_collections.model.semester', ['number' => $this->semester])
            : trans('tuition_fee_collections.model.full_year');
    }

    public function getScopeLabelAttribute(): string
    {
        if ($this->student_id && $this->student) {
            $studentCode = trim((string) ($this->student->student_code ?? ''));
            $studentName = trim((string) ($this->student->fullname ?? ''));

            return $studentCode !== ''
                ? trans('tuition_fee_collections.model.student_scope_code', ['code' => $studentCode])
                : ($studentName !== ''
                    ? trans('tuition_fee_collections.model.student_scope_name', ['name' => $studentName])
                    : trans('tuition_fee_collections.model.student_scope_default'));
        }

        if (filled($this->grade)) {
            return trans('tuition_fee_collections.model.grade_scope', ['grade' => $this->grade]);
        }

        return trans('tuition_fee_collections.model.all_scope');
    }

    public function getDisplayNameAttribute(): string
    {
        if (filled($this->name)) {
            return trim((string) $this->name);
        }

        $parts = array_filter([
            (string) ($this->feeType?->name ?? trans('tuition_fee_collections.model.default_name')),
            $this->scope_label,
            $this->semester_label,
            (string) ($this->schoolYear?->name ?? ''),
        ], fn ($value) => filled($value));

        return implode(' - ', $parts);
    }

    public function getPortalDisplayNameAttribute(): string
    {
        if (filled($this->name)) {
            return trim((string) $this->name);
        }

        if (filled($this->feeType?->name)) {
            return trim((string) $this->feeType->name);
        }

        return trans('tuition_fee_collections.model.default_name');
    }

    public function resolveMonthlyTermNumber(): ?int
    {
        $semester = trim((string) $this->semester);

        if (!Str::startsWith($semester, 'month_')) {
            return null;
        }

        $month = (int) Str::after($semester, 'month_');

        return $month >= 1 && $month <= 12 ? $month : null;
    }
}
