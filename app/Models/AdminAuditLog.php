<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AdminAuditLog extends Model
{
    use HasFactory;

    public const ACTION_LABELS = [
        'student.created' => 'Tạo học sinh',
        'student.imported' => 'Import học sinh',
        'student.parent_email_imported' => 'Import email phụ huynh',
        'student.updated' => 'Cập nhật học sinh',
        'student.deleted' => 'Xóa học sinh',
        'fee_collection.created' => 'Tạo đợt thu',
        'fee_collection.bulk_created' => 'Tạo hàng loạt đợt thu',
        'fee_collection.updated' => 'Cập nhật đợt thu',
        'fee_collection.deleted' => 'Xóa đợt thu',
        'fee_collection.activation_updated' => 'Cập nhật trạng thái đợt thu',
        'fee_collection.generated' => 'Phát sinh học phí',
        'student_fee.updated' => 'Cập nhật khoản học phí',
        'student_fee.adjusted' => 'Điều chỉnh học phí',
        'student_fee.credit_transferred' => 'Chuyển số dư đã thu',
        'student_fee.deleted' => 'Xóa khoản học phí',
        'fee_notice.sent' => 'Gửi phiếu nhắc nợ',
        'fee_notice.bulk_sent' => 'Gửi phiếu nhắc nợ hàng loạt',
        'payment.recorded' => 'Ghi nhận thanh toán',
        'payment.batch_recorded' => 'Thu tất cả công nợ',
        'payment.refunded' => 'Hoàn tiền',
        'payment.deleted' => 'Xóa thanh toán',
        'transaction.status_updated' => 'Cập nhật trạng thái giao dịch',
        'transaction.deleted' => 'Xóa giao dịch',
    ];

    public const SUBJECT_TYPE_LABELS = [
        'Student' => 'Học sinh',
        'FeeCollection' => 'Đợt thu',
        'StudentFee' => 'Khoản học phí',
        'TuitionPayment' => 'Thanh toán',
        'fee_notice_batch' => 'Nhắc nợ hàng loạt',
        'student_import' => 'File import học sinh',
        'parent_email_import' => 'File email phụ huynh',
        'fee_collection_batch' => 'Tạo hàng loạt đợt thu',
        'student_batch_payment' => 'Thu tất cả công nợ',
    ];

    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'description',
        'metadata',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public static function actionLabels(): array
    {
        return self::ACTION_LABELS;
    }

    public static function subjectTypeLabels(): array
    {
        return self::SUBJECT_TYPE_LABELS;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTION_LABELS[$this->action]
            ?? Str::of($this->action)
                ->replace(['.', '_'], ' ')
                ->title()
                ->value();
    }

    public function getSubjectTypeLabelAttribute(): ?string
    {
        if (!$this->subject_type) {
            return null;
        }

        $normalizedType = str_contains($this->subject_type, '\\')
            ? class_basename($this->subject_type)
            : $this->subject_type;

        return self::SUBJECT_TYPE_LABELS[$this->subject_type]
            ?? self::SUBJECT_TYPE_LABELS[$normalizedType]
            ?? Str::of($normalizedType)
                ->replace('_', ' ')
                ->title()
                ->value();
    }
}
