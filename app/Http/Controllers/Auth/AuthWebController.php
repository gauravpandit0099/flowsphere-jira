<?php

namespace App\Http\Controllers\Auth;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Services\Contracts\AuthServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Throwable;

/* web session auth controller */
class AuthWebController extends Controller
{
    public function __construct(
        private readonly AuthServiceInterface $authService
    ) {}

    /* handle web user registration */
    public function register(RegisterRequest $request): RedirectResponse|JsonResponse
    {
        try {
            $user = $this->authService->register(
                $request->validated(),
                $request->ip(),
                $request->userAgent()
            );

            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            $message = 'Welcome to FlowSphere! Your workspace is ready.';

            if ($request->expectsJson()) {
                $request->session()->flash('success', $message);

                return ResponseHelper::success(
                    ['redirect' => route('workspace.home')],
                    $message,
                    Response::HTTP_CREATED
                );
            }

            return redirect()->route('workspace.home')->with('success', $message);
        } catch (Throwable) {
            $message = 'Unable to create your account right now. Please try again.';

            if ($request->expectsJson()) {
                return ResponseHelper::error($message, Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => $message]);
        }
    }

    /* handle web session login */
    public function login(LoginRequest $request): RedirectResponse|JsonResponse
    {
        try {
            $user = $this->authService->attemptLogin(
                $request->only(['email', 'password']),
                $request->boolean('remember'),
                $request->ip(),
                $request->userAgent()
            );

            if (! $user) {
                $message = 'Invalid email or password.';

                if ($request->expectsJson()) {
                    return ResponseHelper::validationError(['email' => [$message]], $message);
                }

                return back()
                    ->withInput($request->only(['email', 'remember']))
                    ->withErrors(['email' => $message]);
            }

            if (! $user->isActive()) {
                $message = 'Your account has been deactivated. Please contact support.';

                if ($request->expectsJson()) {
                    return ResponseHelper::error($message, Response::HTTP_FORBIDDEN, ['email' => [$message]]);
                }

                return back()
                    ->withInput($request->only(['email']))
                    ->withErrors(['email' => $message]);
            }

            $request->session()->regenerate();
            $redirect = redirect()->intended(route('workspace.home'))->getTargetUrl();

            if ($request->expectsJson()) {
                $request->session()->flash('success', "Welcome back, {$user->name}!");

                return ResponseHelper::success(
                    ['redirect' => $redirect],
                    "Welcome back, {$user->name}!"
                );
            }

            return redirect()->to($redirect)->with('success', "Welcome back, {$user->name}!");
        } catch (Throwable) {
            $message = 'Sign-in failed unexpectedly. Please try again.';

            if ($request->expectsJson()) {
                return ResponseHelper::error($message, Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            return back()
                ->withInput($request->only(['email']))
                ->withErrors(['email' => $message]);
        }
    }

    /* handle web session logout */
    public function logout(Request $request): RedirectResponse
    {
        $this->authService->logoutWeb(
            $request->user(),
            $request->ip(),
            $request->userAgent()
        );

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'You have been signed out safely.');
    }

    /* send password reset link */
    public function sendResetLink(ForgotPasswordRequest $request): RedirectResponse|JsonResponse
    {
        try {
            $status = $this->authService->sendPasswordResetLink(
                $request->validated('email'),
                $request->ip(),
                $request->userAgent()
            );

            $sent = $status === Password::RESET_LINK_SENT;

            if ($request->expectsJson()) {
                return $sent
                    ? ResponseHelper::success(null, __($status))
                    : ResponseHelper::validationError(['email' => [__($status)]], __($status));
            }

            return $sent
                ? back()->with('status', __($status))
                : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
        } catch (Throwable) {
            $message = 'Could not send reset email right now. Please try again later.';

            if ($request->expectsJson()) {
                return ResponseHelper::error($message, Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            return back()->withInput($request->only('email'))->withErrors(['email' => $message]);
        }
    }

    /* handle password reset submit */
    public function resetPassword(ResetPasswordRequest $request): RedirectResponse|JsonResponse
    {
        try {
            $status = $this->authService->resetPassword(
                $request->validated(),
                $request->ip(),
                $request->userAgent()
            );

            $done = $status === Password::PASSWORD_RESET;

            if ($request->expectsJson()) {
                if ($done) {
                    $request->session()->flash('status', 'Password reset successfully. You can now sign in.');
                }

                return $done
                    ? ResponseHelper::success(
                        ['redirect' => route('login')],
                        'Password reset successfully. Redirecting to sign in...'
                    )
                    : ResponseHelper::validationError(['email' => [__($status)]], __($status));
            }

            return $done
                ? redirect()->route('login')->with('status', 'Password reset successfully. You can now sign in.')
                : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
        } catch (Throwable) {
            $message = 'Unable to reset your password right now. Please try again.';

            if ($request->expectsJson()) {
                return ResponseHelper::error($message, Response::HTTP_INTERNAL_SERVER_ERROR);
            }

            return back()->withInput($request->only('email'))->withErrors(['email' => $message]);
        }
    }

    /* handle profile update submit */
    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
    {
        try {
            $this->authService->updateProfile(
                $request->user(),
                $request->validated(),
                $request->file('avatar'),
                $request->ip(),
                $request->userAgent()
            );

            return back()->with('success', 'Profile updated successfully.');
        } catch (Throwable) {
            return back()
                ->withInput()
                ->withErrors(['name' => 'Could not save profile changes. Please try again.']);
        }
    }

    /* handle password change submit */
    public function changePassword(ChangePasswordRequest $request): RedirectResponse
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
                return back()->withErrors([
                    'current_password' => 'Your current password is incorrect.',
                ]);
            }

            return back()->with('success', 'Password changed successfully.');
        } catch (Throwable) {
            return back()->withErrors([
                'current_password' => 'Unable to update password right now. Please try again.',
            ]);
        }
    }
}
