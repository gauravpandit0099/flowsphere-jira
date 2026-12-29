@extends('layouts.auth')

@section('title', 'Create Account')
@section('showcase_heading', 'Organize every project, sprint, and task.')
@section('showcase_text', 'Create your account to manage projects, assign issues to members, track boards, and keep every update in one place.')

@section('content')
    <h1 class="fs-auth-title">Create your account</h1>
    <p class="fs-auth-sub">Set up your profile to access FlowSphere</p>

    <form method="POST" action="{{ route('register.store') }}" data-ajax-auth data-loading-text="Creating account..." novalidate>
        @csrf

        <div class="fs-form-grid-2">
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
                <span class="fs-error-text" data-error-for="name">@error('name'){{ $message }}@enderror</span>
            </div>

            <div class="fs-field">
                <label class="fs-label" for="job_title">Job Title <span style="color:#8a9994;font-weight:500;">(optional)</span></label>
                <input
                    id="job_title"
                    name="job_title"
                    type="text"
                    value="{{ old('job_title') }}"
                    placeholder="Software Engineer"
                    class="fs-input @error('job_title') is-invalid @enderror"
                >
                <span class="fs-error-text" data-error-for="job_title">@error('job_title'){{ $message }}@enderror</span>
            </div>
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
            <span class="fs-error-text" data-error-for="email">@error('email'){{ $message }}@enderror</span>
        </div>

        <div class="fs-form-grid-2">
            <div class="fs-field">
                <label class="fs-label" for="password">Password</label>
                <div class="fs-input-wrap">
                    <input
                        id="password"
                        name="password"
                        type="password"
                        placeholder="Min. 8 chars"
                        autocomplete="new-password"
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
                        autocomplete="new-password"
                        required
                        class="fs-input fs-input-has-icon"
                    >
                    <button type="button" class="fs-eye-btn" data-toggle-password="password_confirmation" aria-label="Show password">👁</button>
                </div>
                <span class="fs-error-text" data-error-for="password_confirmation"></span>
            </div>
        </div>

        <div class="fs-strength" style="margin:-4px 0 12px;">
            <div class="fs-strength-bar"><div id="strengthFill" class="fs-strength-fill"></div></div>
            <span id="strengthLabel" class="fs-strength-label"></span>
        </div>

        <div class="fs-field" style="margin-bottom:16px;">
            <label class="fs-check">
                <input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required>
                I agree to the Terms &amp; Privacy Policy
            </label>
            <span class="fs-error-text" data-error-for="terms">@error('terms'){{ $message }}@enderror</span>
        </div>

        <button type="submit" class="fs-btn fs-btn-primary fs-btn-block">Create account →</button>
    </form>

    <p style="text-align:center;font-size:13px;color:#657570;margin:16px 0 0;">
        Already have an account?
        <a href="{{ route('login') }}" class="fs-link">Sign in</a>
    </p>
@endsection
