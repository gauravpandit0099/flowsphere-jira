@extends('layouts.auth')

@section('title', 'Set New Password')
@section('showcase_badge', 'Account Security')
@section('showcase_line_1', 'Secure your account.')
@section('showcase_line_2', 'Set a fresh password.')
@section('showcase_text', 'Once updated, any previously issued API tokens are revoked automatically to keep your workspace protected.')
@section('showcase_meta', 'Protected Credentials')
@section('card_pill', 'New Password')

@section('content')
    <h1 class="fs-auth-title">Set a new password</h1>
    <p class="fs-auth-sub">Choose a fresh password for {{ $email }}</p>

    <form method="POST" action="{{ route('password.update') }}" data-ajax-auth data-loading-text="Updating password..." novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="fs-field">
            <label class="fs-label" for="email">Email Address</label>
            <div class="fs-input-group @error('email') is-invalid @enderror">
                <span class="fs-input-addon" aria-hidden="true">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                </span>
                <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required class="fs-input-bare">
            </div>
            <span class="fs-error-text" data-error-for="email">@error('email'){{ $message }}@enderror</span>
        </div>

        <div class="fs-form-grid-2">
            <div class="fs-field">
                <label class="fs-label" for="password">New Password</label>
                <div class="fs-input-group @error('password') is-invalid @enderror">
                    <span class="fs-input-addon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    </span>
                    <input id="password" name="password" type="password" placeholder="Min. 8 chars" required data-password-strength class="fs-input-bare">
                    <button type="button" class="fs-eye-addon" data-toggle-password="password" aria-label="Show password">👁</button>
                </div>
                <span class="fs-error-text" data-error-for="password">@error('password'){{ $message }}@enderror</span>
            </div>

            <div class="fs-field">
                <label class="fs-label" for="password_confirmation">Confirm Password</label>
                <div class="fs-input-group">
                    <span class="fs-input-addon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    </span>
                    <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Re-enter" required class="fs-input-bare">
                    <button type="button" class="fs-eye-addon" data-toggle-password="password_confirmation" aria-label="Show password">👁</button>
                </div>
                <span class="fs-error-text" data-error-for="password_confirmation"></span>
            </div>
        </div>

        <div class="fs-strength">
            <div class="fs-strength-bar"><div id="strengthFill" class="fs-strength-fill"></div></div>
            <span id="strengthLabel" class="fs-strength-label"></span>
        </div>

        <button type="submit" class="fs-btn fs-btn-primary fs-btn-block" style="margin-top:6px;">Update Password →</button>
    </form>
@endsection
