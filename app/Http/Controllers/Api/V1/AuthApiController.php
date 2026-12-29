<?php

namespace App\Http\Controllers\Api\V1;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Resources\UserResource;
use App\Services\Contracts\AuthServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Password;
use Throwable;

/* sanctum api auth controller */
class AuthApiController extends Controller
{
    public function __construct(
        private readonly AuthServiceInterface $authService
    ) {}

    /* register user and issue token */
    public function register(RegisterRequest $request): JsonResponse
    {
        try {
            $user = $this->authService->register(
                $request->validated(),
                $request->ip(),
                $request->userAgent()
            );

            $device = $request->validated('device_name') ?: 'api';
            $token = $user->createToken($device)->plainTextToken;

            return ResponseHelper::success(
                [
                    'user' => new UserResource($user),
                    'token' => $token,
                    'token_type' => 'Bearer',
                ],
                'Account created successfully.',
                Response::HTTP_CREATED
            );
        } catch (Throwable) {
            return ResponseHelper::error(
                'Unable to create your account right now.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /* authenticate and issue bearer token */
    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->issueApiToken(
                $request->only(['email', 'password']),
                $request->validated('device_name') ?: 'api',
                $request->ip(),
                $request->userAgent()
            );

            if (! $result) {
                return ResponseHelper::unauthorized('Invalid email or password.');
            }

            if ($result['token'] === null) {
                return ResponseHelper::forbidden('Your account has been deactivated.');
            }

            return ResponseHelper::success(
                [
                    'user' => new UserResource($result['user']),
                    'token' => $result['token'],
                    'token_type' => 'Bearer',
                ],
                'Signed in successfully.'
            );
        } catch (Throwable) {
            return ResponseHelper::error(
                'Sign-in failed unexpectedly.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /* get authenticated user profile */
    public function me(Request $request): JsonResponse
    {
        return ResponseHelper::success(
            new UserResource($request->user()),
            'Authenticated user retrieved.'
        );
    }

    /* revoke active api token */
    public function logout(Request $request): JsonResponse
    {
        try {
            $this->authService->revokeApiToken(
                $request->user(),
                $request->ip(),
                $request->userAgent()
            );

            return ResponseHelper::success(null, 'Signed out successfully.');
        } catch (Throwable) {
            return ResponseHelper::error(
                'Logout failed unexpectedly.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /* send password reset link */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        try {
            $status = $this->authService->sendPasswordResetLink(
                $request->validated('email'),
                $request->ip(),
                $request->userAgent()
            );

            if ($status !== Password::RESET_LINK_SENT) {
                return ResponseHelper::error(__($status), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return ResponseHelper::success(null, __($status));
        } catch (Throwable) {
            return ResponseHelper::error(
                'Could not send password reset link right now.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /* reset password with token */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        try {
            $status = $this->authService->resetPassword(
                $request->validated(),
                $request->ip(),
                $request->userAgent()
            );

            if ($status !== Password::PASSWORD_RESET) {
                return ResponseHelper::error(__($status), Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return ResponseHelper::success(null, 'Password reset successfully.');
        } catch (Throwable) {
            return ResponseHelper::error(
                'Unable to reset password right now.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /* update authenticated user profile */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        try {
            $user = $this->authService->updateProfile(
                $request->user(),
                $request->validated(),
                $request->file('avatar'),
                $request->ip(),
                $request->userAgent()
            );

            return ResponseHelper::success(
                new UserResource($user),
                'Profile updated successfully.'
            );
        } catch (Throwable) {
            return ResponseHelper::error(
                'Unable to update profile right now.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }

    /* change authenticated user password */
    public function changePassword(ChangePasswordRequest $request): JsonResponse
    {
        try {
            $changed = $this->authService->changePassword(
                $request->user(),
                $request->validated('current_password'),
                $request->validated('password'),
                $request->ip(),
                $request->userAgent()
            );

            if (! $changed) {
                return ResponseHelper::validationError(
                    ['current_password' => ['Your current password is incorrect.']],
                    'Password verification failed.'
                );
            }

            return ResponseHelper::success(null, 'Password changed successfully.');
        } catch (Throwable) {
            return ResponseHelper::error(
                'Unable to change password right now.',
                Response::HTTP_INTERNAL_SERVER_ERROR
            );
        }
    }
}
