<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

/* render auth and profile views */
class AuthViewController extends Controller
{
    /* show login page */
    public function showLogin(): View
    {
        return view('auth.login');
    }

    /* show register page */
    public function showRegister(): View
    {
        return view('auth.register');
    }

    /* show forgot password page */
    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    /* show reset password form */
    public function showResetPassword(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    /* show profile settings page */
    public function showProfile(Request $request): View
    {
        $user = $request->user();
        $recentLogs = $user->authActivityLogs()->limit(8)->get();

        return view('workspace.profile', [
            'user' => $user,
            'recentLogs' => $recentLogs,
        ]);
    }
}
