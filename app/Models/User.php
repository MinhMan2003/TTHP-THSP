<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_ACCOUNTANT = 'accountant';
    public const ROLE_PARENT = 'parent';
    public const ROLE_STUDENT = 'student';

    // Disable updated_at timestamp
    const UPDATED_AT = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'recovery_email',
        'locale',
        'password',
        'role',
        'student_id',
        'theme',
        'avatar',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Get full avatar URL
    public function getAvatarUrlAttribute(): ?string
    {
        if ($this->avatar) {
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

        return null;
    }

    // Get avatar initials for display
    public function getAvatarInitialsAttribute(): string
    {
        $words = preg_split('/\s+/u', trim((string) $this->name)) ?: [];
        $initials = '';
        foreach ($words as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return mb_substr($initials, 0, 2);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function routeNotificationForMail($notification = null): string
    {
        if ($this->canAccessAdminPanel() && filled($this->recovery_email)) {
            return (string) $this->recovery_email;
        }

        return (string) $this->email;
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public static function assignableRoles(): array
    {
        return [
            self::ROLE_ADMIN => trans('admin_layout.roles.admin'),
            self::ROLE_ACCOUNTANT => trans('admin_layout.roles.accountant'),
        ];
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function isAccountant(): bool
    {
        return $this->hasRole(self::ROLE_ACCOUNTANT);
    }

    public function isParent(): bool
    {
        return $this->hasRole(self::ROLE_PARENT);
    }

    public function isStudent(): bool
    {
        return $this->hasRole(self::ROLE_STUDENT);
    }

    public function canAccessAdminPanel(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canManageAdminSettings(): bool
    {
        return $this->isAdmin();
    }

    public function canManageInternalUsers(): bool
    {
        return $this->isAdmin();
    }

    public function canViewTuitionDashboard(): bool
    {
        return $this->canAccessAdminPanel();
    }

    public function canManageStudents(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canManageFeeCollections(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canViewStudentFees(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canUpdateStudentFees(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canAdjustStudentFees(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canTransferStudentFeeCredits(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canSendFeeNotices(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canViewPayments(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canRecordPayments(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canRefundPayments(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canDeletePayments(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canViewTransactions(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canUpdateTransactions(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canDeleteTransactions(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canViewReceipts(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canViewTuitionReports(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canViewAuditLogs(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }

    public function canViewFeeNoticeDispatches(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_ACCOUNTANT);
    }



    public function canViewStatistics(): bool
    {
        return $this->isAdmin();
    }

    public function getRoleLabelAttribute(): string
    {
        return self::assignableRoles()[$this->role] ?? ucfirst((string) $this->role);
    }
}
