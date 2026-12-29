@extends('layouts.auth')

@section('title', 'Sign In')
@section('showcase_badge', 'Role-Based Workspace')
@section('showcase_line_1', 'Plan every sprint.')
@section('showcase_line_2', 'Deliver with clarity.')
@section('showcase_text', 'A centralized workspace for managing projects, epics, issues, sprints, boards, and team collaboration.')
@section('showcase_meta', 'Structured Issue Tracking')
@section('card_pill', 'Workspace Login')

@section('content')
    <h1 class="fs-auth-title">Sign in to FlowSphere</h1>
    <p class="fs-auth-sub">Enter your credentials to continue.</p>

    <form method="POST" action="{{ route('login.attempt') }}" data-ajax-auth data-loading-text="Signing in..." novalidate>
        @csrf

        <div class="fs-field">
            <label class="fs-label" for="email">Email Address</label>
            <div class="fs-input-group @error('email') is-invalid @enderror">
                <span class="fs-input-addon" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 3.6-6 8-6s8 2 8 6"/></svg>
                </span>
                <input
                    id="email"
                    name="email"
                    type="email"
                    value="{{ old('email') }}"
                    placeholder="you@company.com"
                    autocomplete="email"
                    required
                    class="fs-input-bare"
                >
            </div>
            <span class="fs-error-text" data-error-for="email">@error('email'){{ $message }}@enderror</span>
        </div>

        <div class="fs-field">
            <label class="fs-label" for="password">Password</label>
            <div class="fs-input-group @error('password') is-invalid @enderror">
                <span class="fs-input-addon" aria-hidden="true">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                </span>
                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                    class="fs-input-bare"
                >
                <button type="button" class="fs-eye-addon" data-toggle-password="password" aria-label="Show password">👁</button>
            </div>
            <span class="fs-error-text" data-error-for="password">@error('password'){{ $message }}@enderror</span>
        </div>

        <div class="fs-row-between" style="margin:6px 0 14px;">
            <label class="fs-check">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                Remember me
            </label>
            <a href="{{ route('password.request') }}" class="fs-link">Forgot password?</a>
        </div>

        <div class="fs-secure-tag">
            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
            Secure Login
        </div>

        <button type="submit" class="fs-btn fs-btn-primary fs-btn-block">Log In →</button>
    </form>

    <p style="text-align:center;font-size:12.5px;color:#6c7d89;margin:16px 0 0;">
        Don't have an account?
        <a href="{{ route('register') }}" class="fs-link">Create one</a>
    </p>
@endsection
