<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'phone', 'address', 'profile_photo_path', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const ROLE_ADMIN = 'Admin';

    public const ROLE_BORROWER = 'Borrower';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'must_change_password' => 'boolean',
            'password_reset_at' => 'datetime',
        ];
    }

    /**
     * Determine whether the user holds the Administrator role.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Determine whether the user holds the Borrower role.
     */
    public function isBorrower(): bool
    {
        return $this->role === self::ROLE_BORROWER;
    }

    public function borrowingRequests(): HasMany
    {
        return $this->hasMany(BorrowingRequest::class, 'borrower_id');
    }

    public function reviewedBorrowingRequests(): HasMany
    {
        return $this->hasMany(BorrowingRequest::class, 'reviewed_by');
    }

    public function borrowings(): HasMany
    {
        return $this->hasMany(Borrowing::class, 'borrower_id');
    }

    public function processedReturnRequests(): HasMany
    {
        return $this->hasMany(ReturnRequest::class, 'processed_by');
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class, 'borrower_id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function userNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }

    public function settings(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    public function emailVerification(): HasOne
    {
        return $this->hasOne(EmailVerification::class);
    }
}
