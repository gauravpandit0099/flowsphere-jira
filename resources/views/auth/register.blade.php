@extends('layouts.auth')

@section('title', 'Create Account')
@section('showcase_badge', 'Project Collaboration')
@section('showcase_line_1', 'Organize your work.')
@section('showcase_line_2', 'Move projects forward.')
@section('showcase_text', 'Create your account to manage projects, assign issues to members, track sprint boards, and record every update.')
@section('showcase_meta', 'Boards • Backlog • Sprints')
@section('card_pill', 'Create Account')

@section('content')
    <h1 class="fs-auth-title">Create your account</h1>
    <p class="fs-auth-sub">Set up your profile to access FlowSphere.</p>

    <form method="POST" action="{{ route('register.store') }}" data-ajax-auth data-loading-text="Creating account..." novalidate>
        @csrf

        <div class="fs-form-grid-2">
            <div class="fs-field">
                <label class="fs-label" for="name">Full Name</label>
                <div class="fs-input-group @error('name') is-invalid @enderror">
                    <span class="fs-input-addon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/></svg>
                    </span>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="Alex Morgan" autocomplete="name" required class="fs-input-bare">
                </div>
                <span class="fs-error-text" data-error-for="name">@error('name'){{ $message }}@enderror</span>
            </div>

            <div class="fs-field">
                <label class="fs-label" for="job_title">Job Title</label>
                <div class="fs-input-group @error('job_title') is-invalid @enderror">
                    <span class="fs-input-addon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                    </span>
                    <input id="job_title" name="job_title" type="text" value="{{ old('job_title') }}" placeholder="Optional" class="fs-input-bare">
                </div>
                <span class="fs-error-text" data-error-for="job_title">@error('job_title'){{ $message }}@enderror</span>
            </div>
        </div>

        <div class="fs-field">
            <label class="fs-label" for="email">Email Address</label>
            <div class="fs-input-group @error('email') is-invalid @enderror">
                <span class="fs-input-addon" aria-hidden="true">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                </span>
                <input id="email" name="email" type="email" value="{{ old('email') }}" placeholder="you@company.com" autocomplete="email" required class="fs-input-bare">
            </div>
            <span class="fs-error-text" data-error-for="email">@error('email'){{ $message }}@enderror</span>
        </div>

        <div class="fs-form-grid-2">
            <div class="fs-field">
                <label class="fs-label" for="password">Password</label>
                <div class="fs-input-group @error('password') is-invalid @enderror">
                    <span class="fs-input-addon" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                    </span>
                    <input id="password" name="password" type="password" placeholder="Min. 8 chars" autocomplete="new-password" required data-password-strength class="fs-input-bare">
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
                    <input id="password_confirmation" name="password_confirmation" type="password" placeholder="Re-enter" autocomplete="new-password" required class="fs-input-bare">
                    <button type="button" class="fs-eye-addon" data-toggle-password="password_confirmation" aria-label="Show password">👁</button>
                </div>
                <span class="fs-error-text" data-error-for="password_confirmation"></span>
            </div>
        </div>

        <div class="fs-strength">
            <div class="fs-strength-bar"><div id="strengthFill" class="fs-strength-fill"></div></div>
            <span id="strengthLabel" class="fs-strength-label"></span>
        </div>

        <div class="fs-row-between" style="margin-bottom:14px;">
            <label class="fs-check">
                <input type="checkbox" name="terms" value="1" {{ old('terms') ? 'checked' : '' }} required>
                I agree to Terms &amp; Privacy Policy
            </label>
        </div>
        <span class="fs-error-text" data-error-for="terms" style="margin:-10px 0 10px;">@error('terms'){{ $message }}@enderror</span>

        <button type="submit" class="fs-btn fs-btn-primary fs-btn-block">Create Account →</button>
    </form>

    <p style="text-align:center;font-size:12.5px;color:#6c7d89;margin:14px 0 0;">
        Already have an account?
        <a href="{{ route('login') }}" class="fs-link">Sign in</a>
    </p>
@endsection
