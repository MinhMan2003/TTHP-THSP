<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StudentFee extends Model
{
    use HasFactory;

    protected $fillable = ['student_id', 'fee_collection_id', 'amount', 'paid_amount', 'status'];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeCollection(): BelongsTo
    {
        return $this->belongsTo(FeeCollection::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(TuitionPayment::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(StudentFeeAdjustment::class)->latest('applied_at');
    }

    public function outgoingCreditTransfers(): HasMany
    {
        return $this->hasMany(StudentFeeCreditTransfer::class, 'source_student_fee_id')->latest('transferred_at');
    }

    public function incomingCreditTransfers(): HasMany
    {
        return $this->hasMany(StudentFeeCreditTransfer::class, 'destination_student_fee_id')->latest('transferred_at');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(TuitionPayment::class)->latestOfMany();
    }

    public function latestAdjustment(): HasOne
    {
        return $this->hasOne(StudentFeeAdjustment::class)->latestOfMany('applied_at');
    }

    public function latestOutgoingCreditTransfer(): HasOne
    {
        return $this->hasOne(StudentFeeCreditTransfer::class, 'source_student_fee_id')->latestOfMany('transferred_at');
    }

    public function latestIncomingCreditTransfer(): HasOne
    {
        return $this->hasOne(StudentFeeCreditTransfer::class, 'destination_student_fee_id')->latestOfMany('transferred_at');
    }

    public function scopeStatementVisible(Builder $query): Builder
    {
        return $query->where(function (Builder $statementQuery) {
            $statementQuery
                ->whereHas('feeCollection', function (Builder $feeCollectionQuery) {
                    $feeCollectionQuery->whereNull('student_id');
                })
                ->orWhereHas('feeCollection', function (Builder $feeCollectionQuery) {
                    $feeCollectionQuery->whereColumn('fee_collections.student_id', 'student_fees.student_id');
                });
        });
    }

    public function scopePayerVisible(Builder $query): Builder
    {
        return $query
            ->statementVisible()
            ->whereHas('feeCollection', function (Builder $feeCollectionQuery) {
                $feeCollectionQuery->where('is_active', true);
            });
    }

    public function getRemainingAmountAttribute()
    {
        return max(0, (float) $this->amount - (float) $this->paid_amount);
    }

    public function getIsPaidAttribute()
    {
        return $this->status === 'paid';
    }
}
