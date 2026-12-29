<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Services\Contracts\AuthServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
    public function register(RegisterRequest $request): RedirectResponse
    {
        try {
            $user = $this->authService->register(
                $request->validated(),
                $request->ip(),
                $request->userAgent()
            );

            Auth::guard('web')->login($user);
            $request->session()->regenerate();

            return redirect()
                ->route('workspace.home')
                ->with('success', 'Welcome to FlowSphere! Your private workspace is ready.');
        } catch (Throwable) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => 'Unable to create your account right now. Please try again.']);
        }
    }

    /* handle web session login */
    public function login(LoginRequest $request): RedirectResponse
    {
        try {
            $user = $this->authService->attemptLogin(
                $request->only(['email', 'password']),
                $request->boolean('remember'),
                $request->ip(),
                $request->userAgent()
            );

            if (! $user) {
                return back()
                    ->withInput($request->only(['email', 'remember']))
                    ->withErrors(['email' => 'Invalid email or password.']);
            }

            if (! $user->isActive()) {
                return back()
                    ->withInput($request->only(['email']))
                    ->withErrors(['email' => 'Your account has been deactivated. Please contact support.']);
            }

            $request->session()->regenerate();

            return redirect()
                ->intended(route('workspace.home'))
                ->with('success', "Welcome back, {$user->name}!");
        } catch (Throwable) {
            return back()
                ->withInput($request->only(['email']))
                ->withErrors(['email' => 'Sign-in failed unexpectedly. Please try again.']);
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
    public function sendResetLink(ForgotPasswordRequest $request): RedirectResponse
    {
        try {
            $status = $this->authService->sendPasswordResetLink(
                $request->validated('email'),
                $request->ip(),
                $request->userAgent()
            );

            return $status === Password::RESET_LINK_SENT
                ? back()->with('status', __($status))
                : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
        } catch (Throwable) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Could not send reset email right now. Please try again later.']);
        }
    }

    /* handle password reset submit */
    public function resetPassword(ResetPasswordRequest $request): RedirectResponse
    {
        try {
            $status = $this->authService->resetPassword(
                $request->validated(),
                $request->ip(),
                $request->userAgent()
            );

            return $status === Password::PASSWORD_RESET
                ? redirect()->route('login')->with('status', 'Password reset successfully. You can now sign in.')
                : back()->withInput($request->only('email'))->withErrors(['email' => __($status)]);
        } catch (Throwable) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Unable to reset your password right now. Please try again.']);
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
