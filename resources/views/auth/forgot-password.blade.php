@extends('layouts.auth')

@section('title', 'Forgot Password')
@section('showcase_heading', 'Locked out? No problem.')
@section('showcase_text', 'We will send a secure, time-limited password reset link directly to your registered email address.')

@section('content')
    <h1 class="fs-auth-title">Reset your password</h1>
    <p class="fs-auth-sub">Enter your email and we will send you a reset link</p>

    <form method="POST" action="{{ route('password.email') }}" novalidate>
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
            @error('email')
                <span class="fs-error-text">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="fs-btn fs-btn-primary fs-btn-block" style="margin-top:8px;">Send reset link</button>
    </form>

    <p style="text-align:center;font-size:13px;color:#64748b;margin:22px 0 0;">
        Remembered it?
        <a href="{{ route('login') }}" class="fs-link">Back to sign in</a>
    </p>
@endsection
