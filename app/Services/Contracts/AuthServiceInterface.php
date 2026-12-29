<?php

namespace App\Services\Contracts;

use App\Models\User;
use Illuminate\Http\UploadedFile;

/* auth service contract */
interface AuthServiceInterface
{
    /* register new user account */
    public function register(array $data, ?string $ip = null, ?string $userAgent = null): User;

    /* authenticate web login credentials */
    public function attemptLogin(array $credentials, bool $remember = false, ?string $ip = null, ?string $userAgent = null): ?User;

    /* issue sanctum api token */
    public function issueApiToken(array $credentials, string $deviceName = 'web', ?string $ip = null, ?string $userAgent = null): ?array;

    /* logout web session */
    public function logoutWeb(?User $user, ?string $ip = null, ?string $userAgent = null): void;

    /* revoke active api token */
    public function revokeApiToken(User $user, ?string $ip = null, ?string $userAgent = null): void;

    /* send password reset link */
    public function sendPasswordResetLink(string $email, ?string $ip = null, ?string $userAgent = null): string;

    /* reset password with token */
    public function resetPassword(array $data, ?string $ip = null, ?string $userAgent = null): string;

    /* update profile and avatar */
    public function updateProfile(User $user, array $data, ?UploadedFile $avatar = null, ?string $ip = null, ?string $userAgent = null): User;

    /* change user password */
    public function changePassword(User $user, string $currentPassword, string $newPassword, ?string $ip = null, ?string $userAgent = null): bool;
}
