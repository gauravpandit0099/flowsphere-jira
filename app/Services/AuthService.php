<?php

namespace App\Services;

use App\Helpers\AvatarHelper;
use App\Models\AuthActivityLog;
use App\Models\User;
use App\Services\Contracts\AuthServiceInterface;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/* auth and profile service */
class AuthService implements AuthServiceInterface
{
    /* register user in transaction */
    public function register(array $data, ?string $ip = null, ?string $userAgent = null): User
    {
        DB::beginTransaction();

        try {
            $user = User::create([
                'name' => trim($data['name']),
                'username' => $this->generateUniqueUsername($data['email']),
                'email' => mb_strtolower(trim($data['email'])),
                'password' => $data['password'],
                'job_title' => isset($data['job_title']) ? trim($data['job_title']) : null,
                'avatar_color' => AvatarHelper::colorFor($data['email']),
                'account_status' => 'active',
                'notify_by_email' => true,
                'timezone' => $data['timezone'] ?? 'UTC',
                'last_login_at' => now(),
                'last_login_ip' => $ip,
            ]);

            // $this->logEvent($user->id, 'registered', $ip, $userAgent);

            DB::commit();

            event(new Registered($user));

            return $user;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('User registration failed.', [
                'email' => $data['email'] ?? null,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /* authenticate web session login */
    public function attemptLogin(
        array $credentials,
        bool $remember = false,
        ?string $ip = null,
        ?string $userAgent = null
    ): ?User {
        $email = mb_strtolower(trim($credentials['email']));

        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            // $this->logEvent($user?->id, 'login_failed', $ip, $userAgent, ['email' => $email]);

            return null;
        }

        if (! $user->isActive()) {
            // $this->logEvent($user->id, 'login_blocked_inactive', $ip, $userAgent);

            return $user;
        }

        DB::beginTransaction();

        try {
            Auth::guard('web')->login($user, $remember);

            $user->forceFill([
                'last_login_at' => now(),
                'last_login_ip' => $ip,
            ])->save();

            // $this->logEvent($user->id, 'login_success', $ip, $userAgent);

            DB::commit();

            return $user;
        } catch (Throwable $exception) {
            DB::rollBack();
            Auth::guard('web')->logout();
            Log::error('Web login transaction failed.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /* issue sanctum access token */
    public function issueApiToken(
        array $credentials,
        string $deviceName = 'web',
        ?string $ip = null,
        ?string $userAgent = null
    ): ?array {
        $email = mb_strtolower(trim($credentials['email']));
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            // $this->logEvent($user?->id, 'api_login_failed', $ip, $userAgent, ['email' => $email]);

            return null;
        }

        if (! $user->isActive()) {
            // $this->logEvent($user->id, 'api_login_blocked_inactive', $ip, $userAgent);

            return ['user' => $user, 'token' => null];
        }

        DB::beginTransaction();

        try {
            $token = $user->createToken($deviceName)->plainTextToken;

            $user->forceFill([
                'last_login_at' => now(),
                'last_login_ip' => $ip,
            ])->save();

            // $this->logEvent($user->id, 'api_login_success', $ip, $userAgent, [
            //     'device' => $deviceName,
            // ]);

            DB::commit();

            return [
                'user' => $user->fresh(),
                'token' => $token,
            ];
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('API token issuance failed.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /* logout web session */
    public function logoutWeb(?User $user, ?string $ip = null, ?string $userAgent = null): void
    {
        if ($user) {
            // $this->logEvent($user->id, 'logout', $ip, $userAgent);
        }

        Auth::guard('web')->logout();
    }

    /* revoke active sanctum token */
    public function revokeApiToken(User $user, ?string $ip = null, ?string $userAgent = null): void
    {
        DB::beginTransaction();

        try {
            $user->currentAccessToken()?->delete();
            // $this->logEvent($user->id, 'api_logout', $ip, $userAgent);

            DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('API logout failed.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /* send reset email link */
    public function sendPasswordResetLink(string $email, ?string $ip = null, ?string $userAgent = null): string
    {
        $normalized = mb_strtolower(trim($email));
        $status = Password::broker()->sendResetLink(['email' => $normalized]);

        $user = User::where('email', $normalized)->first();
        // $this->logEvent($user?->id, 'password_reset_requested', $ip, $userAgent, [
        //     'status' => $status,
        // ]);

        return $status;
    }

    /* reset password in transaction */
    public function resetPassword(array $data, ?string $ip = null, ?string $userAgent = null): string
    {
        DB::beginTransaction();

        try {
            $status = Password::broker()->reset(
                [
                    'email' => mb_strtolower(trim($data['email'])),
                    'password' => $data['password'],
                    'password_confirmation' => $data['password_confirmation'],
                    'token' => $data['token'],
                ],
                function (User $user, string $password) use ($ip, $userAgent): void {
                    $user->forceFill([
                        'password' => $password,
                        'remember_token' => Str::random(60),
                    ])->save();

                    /* revoke old api tokens */
                    $user->tokens()->delete();

                    // $this->logEvent($user->id, 'password_reset_completed', $ip, $userAgent);

                    event(new PasswordReset($user));
                }
            );

            DB::commit();

            return $status;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Password reset failed.', [
                'email' => $data['email'] ?? null,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /* update profile and avatar */
    public function updateProfile(
        User $user,
        array $data,
        ?UploadedFile $avatar = null,
        ?string $ip = null,
        ?string $userAgent = null
    ): User {
        DB::beginTransaction();

        $oldAvatar = $user->avatar_path;
        $newAvatar = null;

        try {
            $updates = [
                'name' => trim($data['name']),
                'job_title' => isset($data['job_title']) ? trim($data['job_title']) : $user->job_title,
                'notify_by_email' => array_key_exists('notify_by_email', $data)
                    ? (bool) $data['notify_by_email']
                    : $user->notify_by_email,
                'timezone' => $data['timezone'] ?? $user->timezone,
            ];

            if (! empty($data['username'])) {
                $updates['username'] = mb_strtolower(trim($data['username']));
            }

            if ($avatar) {
                $newAvatar = $avatar->store('avatars', 'public');
                $updates['avatar_path'] = $newAvatar;
            } elseif (! empty($data['remove_avatar'])) {
                $updates['avatar_path'] = null;
            }

            $user->forceFill($updates)->save();

            // $this->logEvent($user->id, 'profile_updated', $ip, $userAgent);

            DB::commit();

            /* delete old avatar file */
            if (($newAvatar || ! empty($data['remove_avatar'])) && $oldAvatar) {
                Storage::disk('public')->delete($oldAvatar);
            }

            return $user->fresh();
        } catch (Throwable $exception) {
            DB::rollBack();

            if ($newAvatar) {
                Storage::disk('public')->delete($newAvatar);
            }

            Log::error('Profile update failed.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /* change password after verification */
    public function changePassword(
        User $user,
        string $currentPassword,
        string $newPassword,
        ?string $ip = null,
        ?string $userAgent = null
    ): bool {
        if (! Hash::check($currentPassword, $user->password)) {
            // $this->logEvent($user->id, 'password_change_failed', $ip, $userAgent);

            return false;
        }

        DB::beginTransaction();

        try {
            $user->forceFill([
                'password' => $newPassword,
                'remember_token' => Str::random(60),
            ])->save();

            // $this->logEvent($user->id, 'password_changed', $ip, $userAgent);

            DB::commit();

            return true;
        } catch (Throwable $exception) {
            DB::rollBack();
            Log::error('Password change failed.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /* build unique username slug */
    private function generateUniqueUsername(string $email): string
    {
        $base = AvatarHelper::usernameFromEmail($email);
        $candidate = $base;
        $suffix = 1;

        while (User::withTrashed()->where('username', $candidate)->exists()) {
            $candidate = mb_substr($base, 0, 44).$suffix;
            $suffix++;
        }

        return $candidate;
    }

    /* write auth audit log */
    private function logEvent(
        ?int $userId,
        string $eventType,
        ?string $ip = null,
        ?string $userAgent = null,
        array $metadata = []
    ): void {
        try {
            AuthActivityLog::create([
                'user_id' => $userId,
                'event_type' => $eventType,
                'ip_address' => $ip,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 500) : null,
                'metadata' => empty($metadata) ? null : $metadata,
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Failed to record auth activity log.', [
                'event_type' => $eventType,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
