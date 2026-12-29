@extends('layouts.auth')

@section('title', 'Sign In')
@section('showcase_heading', 'Plan clearly. Ship with momentum.')
@section('showcase_text', 'Your modern Jira-like workspace with floating boards, smart sprints, and clean per-user security.')

@section('content')
    <h1 class="fs-auth-title">Welcome back</h1>
    <p class="fs-auth-sub">Sign in to your FlowSphere workspace</p>

    <form method="POST" action="{{ route('login.attempt') }}" novalidate>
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

        <div class="fs-field">
            <label class="fs-label" for="password">Password</label>
            <div class="fs-input-wrap">
                <input
                    id="password"
                    name="password"
                    type="password"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                    class="fs-input fs-input-has-icon @error('password') is-invalid @enderror"
                >
                <button type="button" class="fs-eye-btn" data-toggle-password="password" aria-label="Show password">👁</button>
            </div>
            @error('password')
                <span class="fs-error-text">{{ $message }}</span>
            @enderror
        </div>

        <div class="fs-row-between" style="margin-bottom:22px;">
            <label class="fs-check">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                Remember me
            </label>
            <a href="{{ route('password.request') }}" class="fs-link">Forgot password?</a>
        </div>

        <button type="submit" class="fs-btn fs-btn-primary fs-btn-block">Sign in to Workspace →</button>
    </form>

    <p style="text-align:center;font-size:13px;color:#64748b;margin:22px 0 0;">
        Don't have an account?
        <a href="{{ route('register') }}" class="fs-link">Create one</a>
    </p>
@endsection
