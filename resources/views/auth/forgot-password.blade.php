@extends('layouts.auth')

@section('title', 'Forgot Password')
@section('showcase_badge', 'Account Recovery')
@section('showcase_line_1', 'Recover your access.')
@section('showcase_line_2', 'Get back to work.')
@section('showcase_text', 'Enter your registered email address and we will send a time-limited link to reset your password safely.')
@section('showcase_meta', 'Protected Credentials')
@section('card_pill', 'Password Reset')

@section('content')
    <h1 class="fs-auth-title">Reset your password</h1>
    <p class="fs-auth-sub">Enter your email to receive a reset link.</p>

    <form method="POST" action="{{ route('password.email') }}" data-ajax-auth data-loading-text="Sending link..." novalidate>
        @csrf

        <div class="fs-field" style="margin-bottom:18px;">
            <label class="fs-label" for="email">Email Address</label>
            <div class="fs-input-group @error('email') is-invalid @enderror">
                <span class="fs-input-addon" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                </span>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@company.com" autocomplete="email" required class="fs-input-bare">
            </div>
            <span class="fs-error-text" data-error-for="email">@error('email'){{ $message }}@enderror</span>
        </div>

        <button type="submit" class="fs-btn fs-btn-primary fs-btn-block">Send Reset Link →</button>
    </form>

    <p style="text-align:center;font-size:12.5px;color:#6c7d89;margin:18px 0 0;">
        Remembered it?
        <a href="{{ route('login') }}" class="fs-link">Back to sign in</a>
    </p>
@endsection
