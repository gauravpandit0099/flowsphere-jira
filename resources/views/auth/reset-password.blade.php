@extends('layouts.auth')

@section('title', 'Set New Password')
@section('showcase_heading', 'Set a fresh password for your account.')
@section('showcase_text', 'Once updated, any older API tokens are cleared automatically to keep your workspace secure.')

@section('content')
    <h1 class="fs-auth-title">Set a new password</h1>
    <p class="fs-auth-sub">Choose a fresh password for {{ $email }}</p>

    <form method="POST" action="{{ route('password.update') }}" data-ajax-auth data-loading-text="Updating password..." novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="fs-field">
            <label class="fs-label" for="email">Email Address</label>
            <input
                id="email"
                name="email"
                type="email"
                value="{{ old('email', $email) }}"
                required
                class="fs-input @error('email') is-invalid @enderror"
            >
            <span class="fs-error-text" data-error-for="email">@error('email'){{ $message }}@enderror</span>
        </div>

        <div class="fs-form-grid-2">
            <div class="fs-field">
                <label class="fs-label" for="password">New Password</label>
                <div class="fs-input-wrap">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        placeholder="Min. 8 chars"
                        required
                        data-password-strength
                        class="fs-input fs-input-has-icon @error('password') is-invalid @enderror"
                    >
                    <button type="button" class="fs-eye-btn" data-toggle-password="password" aria-label="Show password">👁</button>
                </div>
                <span class="fs-error-text" data-error-for="password">@error('password'){{ $message }}@enderror</span>
            </div>

            <div class="fs-field">
                <label class="fs-label" for="password_confirmation">Confirm Password</label>
                <div class="fs-input-wrap">
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        placeholder="Re-enter password"
                        required
                        class="fs-input fs-input-has-icon"
                    >
                    <button type="button" class="fs-eye-btn" data-toggle-password="password_confirmation" aria-label="Show password">👁</button>
                </div>
                <span class="fs-error-text" data-error-for="password_confirmation"></span>
            </div>
        </div>

        <div class="fs-strength" style="margin:-4px 0 18px;">
            <div class="fs-strength-bar"><div id="strengthFill" class="fs-strength-fill"></div></div>
            <span id="strengthLabel" class="fs-strength-label"></span>
        </div>

        <button type="submit" class="fs-btn fs-btn-primary fs-btn-block">Update password →</button>
    </form>
@endsection
