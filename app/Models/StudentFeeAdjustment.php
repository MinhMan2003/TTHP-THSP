<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentFeeAdjustment extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_fee_id',
        'user_id',
        'adjustment_type',
        'amount',
        'amount_delta',
        'previous_amount',
        'resulting_amount',
        'note',
        'applied_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'amount_delta' => 'decimal:2',
        'previous_amount' => 'decimal:2',
        'resulting_amount' => 'decimal:2',
        'applied_at' => 'datetime',
    ];

    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
