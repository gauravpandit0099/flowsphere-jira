@extends('layouts.auth')

@section('title', 'Forgot Password')
@section('showcase_heading', 'Recover access to your workspace.')
@section('showcase_text', 'Enter your registered email address and we will send a secure link to set a new password.')

@section('content')
    <h1 class="fs-auth-title">Reset your password</h1>
    <p class="fs-auth-sub">Enter your email and we will send you a reset link</p>

    <form method="POST" action="{{ route('password.email') }}" data-ajax-auth data-loading-text="Sending link..." novalidate>
        @csrf

        <div class="fs-field">
            <label class="fs-label" for="email">Email Address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email') }}"
                placeholder="you@company.com"
                autocomplete="email"
                required
                class="fs-input @error('email') is-invalid @enderror"
            >
            <span class="fs-error-text" data-error-for="email">@error('email'){{ $message }}@enderror</span>
        </div>

        <button type="submit" class="fs-btn fs-btn-primary fs-btn-block" style="margin-top:8px;">Send reset link</button>
    </form>

    <p style="text-align:center;font-size:13px;color:#657570;margin:20px 0 0;">
        Remembered it?
        <a href="{{ route('login') }}" class="fs-link">Back to sign in</a>
    </p>
@endsection
