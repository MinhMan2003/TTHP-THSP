<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class TuitionPayment extends Model
{
    use HasFactory;

    protected $table = 'payments';

    protected $fillable = [
        'order_id',
        'student_fee_id',
        'user_id',
        'payment_method',
        'transaction_id',
        'order_code',
        'amount',
        'status',
        'payment_data',
        'paid_at',
        'refunded_at',
        'refund_reason',
        'note',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_data' => 'array',
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
    ];

    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(PaymentReceipt::class, 'payment_id');
    }

    public function getPayerNameAttribute(): string
    {
        $payload = $this->paymentPayload();
        $derivedPayerName = $this->resolveDerivedPayerName($payload);

        return (string) (
            data_get($payload, 'payer_name')
            ?: data_get($payload, 'buyer_name')
            ?: $derivedPayerName
            ?: $this->user?->name
            ?: $this->studentFee?->student?->fullname
            ?: 'Chưa có thông tin'
        );
    }

    public function getPayerRoleLabelAttribute(): string
    {
        $payloadRole = data_get($this->paymentPayload(), 'payer_role');
        $payloadRole = $this->normalizePayerRoleLabel($payloadRole);
        $derivedPayerRole = $this->resolveDerivedPayerRoleLabel($this->paymentPayload());

        if (filled($payloadRole)) {
            return (string) $payloadRole;
        }

        if (filled($derivedPayerRole)) {
            return $derivedPayerRole;
        }

        return match ($this->user?->role) {
            User::ROLE_PARENT => 'Phụ huynh',
            User::ROLE_STUDENT => 'Học sinh',
            User::ROLE_ACCOUNTANT => 'Kế toán',
            User::ROLE_ADMIN => 'Quản trị hệ thống',
            default => 'Người đóng',
        };

    }

    protected function resolveDerivedPayerName(array $payload): ?string
    {
        if (($payload['source'] ?? null) !== 'admin_fee_notice_statement') {
            return null;
        }

        $student = $this->studentFee?->student;
        $payerName = trim((string) ($student?->parent_name ?: $student?->fullname ?: ''));

        return $payerName !== '' ? $payerName : null;
    }

    protected function resolveDerivedPayerRoleLabel(array $payload): ?string
    {
        if (($payload['source'] ?? null) !== 'admin_fee_notice_statement') {
            return null;
        }

        $student = $this->studentFee?->student;

        return filled($student?->parent_name) || filled($student?->parent_email) || filled($student?->parent_phone)
            ? 'Phụ huynh'
            : 'Học sinh';
    }

    protected function normalizePayerRoleLabel(mixed $role): ?string
    {
        $role = trim((string) $role);

        if ($role === '') {
            return null;
        }

        return match ($role) {
            'Phụ huynh', 'Phá»¥ huynh', 'PhÃ¡Â»Â¥ huynh' => 'Phụ huynh',
            'Học sinh', 'Há»c sinh', 'HÃ¡Â»Âc sinh' => 'Học sinh',
            'Kế toán', 'Káº¿ toÃ¡n', 'Káº¿ toán' => 'Kế toán',
            'Quản trị hệ thống', 'Quáº£n trá»‹ há»‡ thá»‘ng' => 'Quản trị hệ thống',
            'Người đóng', 'NgÆ°á»i Ä‘Ã³ng' => 'Người đóng',
            default => $role,
        };
    }

    public function paymentPayload(): array
    {
        if (is_array($this->payment_data)) {
            return $this->payment_data;
        }

        if (!filled($this->payment_data)) {
            return [];
        }

        $decoded = json_decode((string) $this->payment_data, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function payosExpiresAt(): ?Carbon
    {
        $payload = $this->paymentPayload();
        $expiresAt = data_get($payload, 'expires_at') ?? data_get($payload, 'payment_data.expires_at');

        if (!filled($expiresAt)) {
            return null;
        }

        try {
            return Carbon::parse((string) $expiresAt);
        } catch (\Throwable) {
            return null;
        }
    }

    public function isPayOSPayment(): bool
    {
        return $this->payment_method === 'payos';
    }

    public function shouldAutoExpirePayOS(): bool
    {
        $expiresAt = $this->payosExpiresAt();

        return $this->isPayOSPayment()
            && in_array($this->status, ['pending', 'processing'], true)
            && $expiresAt instanceof Carbon
            && $expiresAt->isPast();
    }

    public function displayStatusMeta(): array
    {
        $expiresAt = $this->payosExpiresAt();
        $expiresAtLabel = $expiresAt?->format('d/m/Y H:i');
        $isExpiredCancellation = $this->status === 'cancelled'
            && str_contains(mb_strtolower((string) $this->note), 'hết hạn');

        return match ($this->status) {
            'completed' => [
                'key' => 'completed',
                'label' => 'Hoàn thành',
                'hint' => null,
                'bootstrap_class' => 'success',
                'custom_class' => 'completed',
            ],
            'refunded' => [
                'key' => 'refunded',
                'label' => 'Đã hoàn tiền',
                'hint' => $this->refunded_at?->format('d/m/Y H:i')
                    ? 'Hoàn tiền lúc ' . $this->refunded_at->format('d/m/Y H:i') . '.'
                    : null,
                'bootstrap_class' => 'info',
                'custom_class' => 'refunded',
            ],
            'failed' => [
                'key' => 'failed',
                'label' => 'Thất bại',
                'hint' => filled($this->note) ? (string) $this->note : null,
                'bootstrap_class' => 'danger',
                'custom_class' => 'failed',
            ],
            'cancelled' => [
                'key' => 'cancelled',
                'label' => $isExpiredCancellation ? 'Đã hết hạn' : 'Đã hủy',
                'hint' => $isExpiredCancellation && $expiresAtLabel
                    ? 'Thanh toán hết hạn lúc ' . $expiresAtLabel . '.'
                    : (filled($this->note) ? (string) $this->note : null),
                'bootstrap_class' => 'secondary',
                'custom_class' => $isExpiredCancellation ? 'expired' : 'cancelled',
            ],
            'processing' => [
                'key' => 'processing',
                'label' => 'Đang xử lý',
                'hint' => $expiresAtLabel ? 'Còn hiệu lực đến ' . $expiresAtLabel . '.' : null,
                'bootstrap_class' => 'warning',
                'custom_class' => 'processing',
            ],
            default => [
                'key' => 'pending',
                'label' => $this->payment_method === 'payos' ? 'Chờ thanh toán' : 'Chờ ghi nhận',
                'hint' => $this->payment_method === 'payos'
                    ? ($expiresAtLabel ? 'Còn hiệu lực đến ' . $expiresAtLabel . '.' : null)
                    : (filled($this->note) ? (string) $this->note : null),
                'bootstrap_class' => 'warning',
                'custom_class' => 'pending',
            ],
        };
    }

    public function displayStatusBadgeClass(): string
    {
        $meta = $this->displayStatusMeta();

        return 'bg-' . ($meta['bootstrap_class'] ?? 'secondary');
    }
}
