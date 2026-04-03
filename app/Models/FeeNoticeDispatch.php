<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeNoticeDispatch extends Model
{
    use HasFactory;

    public const STATUS_QUEUED = 'queued';
    public const STATUS_PROCESSING = 'processing';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'dispatch_key',
        'batch_key',
        'channel',
        'student_id',
        'initiated_by_user_id',
        'email',
        'status',
        'trigger_source',
        'reminder_scope',
        'template_key',
        'template_snapshot',
        'remaining_amount',
        'subject_snapshot',
        'message_preview',
        'queued_at',
        'processing_started_at',
        'sent_at',
        'failed_at',
        'error_message',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'template_snapshot' => 'array',
            'metadata' => 'array',
            'remaining_amount' => 'decimal:2',
            'queued_at' => 'datetime',
            'processing_started_at' => 'datetime',
            'sent_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    public static function statusLabels(): array
    {
        return [
            self::STATUS_QUEUED => 'Đã xếp hàng',
            self::STATUS_PROCESSING => 'Đang gửi',
            self::STATUS_SENT => 'Đã gửi',
            self::STATUS_FAILED => 'Thất bại',
            self::STATUS_SKIPPED => 'Bỏ qua',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by_user_id');
    }
}
