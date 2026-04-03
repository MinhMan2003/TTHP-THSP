<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentFeeCreditTransfer extends Model
{
    use HasFactory;

    protected $fillable = [
        'source_student_fee_id',
        'destination_student_fee_id',
        'user_id',
        'amount',
        'note',
        'transferred_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'transferred_at' => 'datetime',
    ];

    public function sourceStudentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class, 'source_student_fee_id');
    }

    public function destinationStudentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class, 'destination_student_fee_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
