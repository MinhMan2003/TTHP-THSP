<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Schema;

class ParentAccount extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'parent_accounts';

    protected $fillable = [
        'name',
        'email',
        'locale',
        'theme',
        'avatar',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getRoleAttribute(): string
    {
        return User::ROLE_PARENT;
    }

    public function getStudentIdAttribute(): ?int
    {
        return null;
    }

    public function getRecoveryEmailAttribute(): ?string
    {
        return null;
    }

    public function getStudentAttribute(): ?Student
    {
        return null;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isAdmin(): bool
    {
        return false;
    }

    public function isAccountant(): bool
    {
        return false;
    }

    public function isParent(): bool
    {
        return true;
    }

    public function isStudent(): bool
    {
        return false;
    }

    public function canAccessAdminPanel(): bool
    {
        return false;
    }

    public function canManageInternalUsers(): bool
    {
        return false;
    }

    public function canManageAdminSettings(): bool
    {
        return false;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function routeNotificationForMail($notification = null): string
    {
        return (string) $this->email;
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class, 'parent_email', 'email');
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
        $words = preg_split('/\s+/u', trim((string) $this->name)) ?: [];
        $initials = '';

        foreach ($words as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return mb_substr($initials ?: 'PH', 0, 2);
    }

    public function getRoleLabelAttribute(): string
    {
        return trans('profile.roles.parent');
    }

    public static function preferenceColumnsAvailable(): array
    {
        static $availableColumns = null;

        if ($availableColumns === null) {
            $availableColumns = [
                'locale' => Schema::hasColumn('parent_accounts', 'locale'),
                'theme' => Schema::hasColumn('parent_accounts', 'theme'),
            ];
        }

        return $availableColumns;
    }
}
