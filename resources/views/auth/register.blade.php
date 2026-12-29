@extends('layouts.auth')

@section('title', 'Create Account')
@section('showcase_heading', 'Start shipping faster in seconds.')
@section('showcase_text', 'Create your FlowSphere account to organize projects, sprints, issues, and team workflows.')

@section('content')
    <h1 class="fs-auth-title">Create your account</h1>
    <p class="fs-auth-sub">Set up your workspace credentials below</p>

    <form method="POST" action="{{ route('register.store') }}" novalidate>
        @csrf

        <div class="fs-field">
            <label class="fs-label" for="name">Full Name</label>
            <input
                id="name"
                name="name"
                type="text"
                value="{{ old('name') }}"
                placeholder="Alex Morgan"
                autocomplete="name"
                required
                class="fs-input @error('name') is-invalid @enderror"
            >
            @error('name')
                <span class="fs-error-text">{{ $message }}</span>
            @enderror
        </div>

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

        <div class="fs-field">
            <label class="fs-label" for="job_title">Role / Job Title <span style="color:#94a3b8;font-weight:500;">(optional)</span></label>
            <input
                id="job_title"
                name="job_title"
                type="text"
                value="{{ old('job_title') }}"
                placeholder="e.g. Software Engineer"
                class="fs-input @error('job_title') is-invalid @enderror"
            >
            @error('job_title')
                <span class="fs-error-text">{{ $message }}</span>
            @enderror
        </div>

        <div class="fs-field">
            <label class="fs-label" for="password">Password</label>
            <div class="fs-input-wrap">
                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Min. 8 chars with letters & numbers"
                    autocomplete="new-password"
                    required
                    data-password-strength
                    class="fs-input fs-input-has-icon @error('password') is-invalid @enderror"
                >
                <button type="button" class="fs-eye-btn" data-toggle-password="password" aria-label="Show password">👁</button>
            </div>
            <div class="fs-strength">
                <div class="fs-strength-bar"><div id="strengthFill" class="fs-strength-fill"></div></div>
                <span id="strengthLabel" class="fs-strength-label"></span>
            </div>
            @error('password')
                <span class="fs-error-text">{{ $message }}</span>
            @enderror
        </div>

        <div class="fs-field">
            <label class="fs-label" for="password_confirmation">Confirm Password</label>
            <div class="fs-input-wrap">
                <input
                    id="password_confirmation"
                    name="password_confirmation"
                    type="password"
                    placeholder="Re-enter your password"
                    autocomplete="new-password"
                    required
                    class="fs-input fs-input-has-icon"
                >
                <button type="button" class="fs-eye-btn" data-toggle-password="password_confirmation" aria-label="Show password">👁</button>
            </div>
        </div>

        <div class="fs-field" style="margin-bottom:20px;">
            <label class="fs-check">
                <input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required>
                I agree to the Terms &amp; Privacy Policy
            </label>
            @error('terms')
                <span class="fs-error-text">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="fs-btn fs-btn-primary fs-btn-block">Create account →</button>
    </form>

    <p style="text-align:center;font-size:13px;color:#64748b;margin:20px 0 0;">
        Already have an account?
        <a href="{{ route('login') }}" class="fs-link">Sign in</a>
    </p>
@endsection
