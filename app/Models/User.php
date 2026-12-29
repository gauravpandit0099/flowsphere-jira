<?php

namespace App\Models;

use App\Helpers\AvatarHelper;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;

/* primary authenticated user model */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'job_title',
        'avatar_path',
        'avatar_color',
        'account_status',
        'notify_by_email',
        'timezone',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = [
        'initials',
        'avatar_url',
    ];

    /* cast model attributes */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'notify_by_email' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /* user auth activity logs */
    public function authActivityLogs(): HasMany
    {
        return $this->hasMany(AuthActivityLog::class)->latest('created_at');
    }

    /* compute fallback avatar initials */
    public function getInitialsAttribute(): string
    {
        return AvatarHelper::initials($this->name);
    }

    /* resolve public avatar url */
    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar_path
            ? Storage::disk('public')->url($this->avatar_path)
            : null;
    }

    /* check active account status */
    public function isActive(): bool
    {
        return $this->account_status === 'active';
    }

    /* send reset password notification */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
