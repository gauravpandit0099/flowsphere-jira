@extends('layouts.app')

@section('title', 'Profile & Security')

@section('content')
    <div class="fs-grid-bento">
        {{-- profile update form --}}
        <section class="fs-card">
            <h1 class="fs-section-title" style="font-size:18px;">Profile Settings</h1>

            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;margin-bottom:22px;">
                    <span id="avatarPreview" class="fs-avatar fs-avatar-lg" style="background:{{ $user->avatar_color }};">
                        @if($user->avatar_url)
                            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
                        @else
                            {{ $user->initials }}
                        @endif
                    </span>
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        <label class="fs-btn fs-btn-ghost fs-btn-sm" for="avatarInput" style="width:fit-content;">Upload photo</label>
                        <input id="avatarInput" type="file" name="avatar" accept="image/png,image/jpeg,image/webp" style="display:none;">
                        @if($user->avatar_url)
                            <label class="fs-check" style="font-size:12px;">
                                <input type="checkbox" name="remove_avatar" value="1"> Remove current photo
                            </label>
                        @endif
                        <span style="font-size:11px;color:#94a3b8;">PNG, JPG, or WEBP up to 2 MB</span>
                        @error('avatar')
                            <span class="fs-error-text">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="fs-grid-2">
                    <div class="fs-field">
                        <label class="fs-label" for="name">Full Name</label>
                        <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required class="fs-input @error('name') is-invalid @enderror">
                        @error('name')<span class="fs-error-text">{{ $message }}</span>@enderror
                    </div>

                    <div class="fs-field">
                        <label class="fs-label" for="username">Username</label>
                        <input id="username" name="username" type="text" value="{{ old('username', $user->username) }}" class="fs-input @error('username') is-invalid @enderror">
                        @error('username')<span class="fs-error-text">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="fs-grid-2">
                    <div class="fs-field">
                        <label class="fs-label" for="job_title">Job Title</label>
                        <input id="job_title" name="job_title" type="text" value="{{ old('job_title', $user->job_title) }}" placeholder="e.g. Product Engineer" class="fs-input">
                    </div>

                    <div class="fs-field">
                        <label class="fs-label" for="timezone">Timezone</label>
                        <select id="timezone" name="timezone" class="fs-select">
                            @foreach(['UTC', 'Asia/Kolkata', 'America/New_York', 'America/Los_Angeles', 'Europe/London', 'Europe/Berlin'] as $tz)
                                <option value="{{ $tz }}" {{ old('timezone', $user->timezone) === $tz ? 'selected' : '' }}>{{ $tz }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="fs-field" style="margin-bottom:20px;">
                    <input type="hidden" name="notify_by_email" value="0">
                    <label class="fs-check">
                        <input type="checkbox" name="notify_by_email" value="1" {{ old('notify_by_email', $user->notify_by_email) ? 'checked' : '' }}>
                        Receive email notifications for issue assignments &amp; mentions
                    </label>
                </div>

                <button type="submit" class="fs-btn fs-btn-primary">Save profile changes</button>
            </form>
        </section>

        {{-- change password form --}}
        <section class="fs-card">
            <h2 class="fs-section-title" style="font-size:18px;">Change Password</h2>

            <form method="POST" action="{{ route('profile.password') }}">
                @csrf
                @method('PUT')

                <div class="fs-field">
                    <label class="fs-label" for="current_password">Current Password</label>
                    <div class="fs-input-wrap">
                        <input id="current_password" name="current_password" type="password" required class="fs-input fs-input-has-icon @error('current_password') is-invalid @enderror">
                        <button type="button" class="fs-eye-btn" data-toggle-password="current_password" aria-label="Show password">👁</button>
                    </div>
                    @error('current_password')<span class="fs-error-text">{{ $message }}</span>@enderror
                </div>

                <div class="fs-field">
                    <label class="fs-label" for="new_password">New Password</label>
                    <div class="fs-input-wrap">
                        <input id="new_password" name="password" type="password" required data-password-strength class="fs-input fs-input-has-icon @error('password') is-invalid @enderror">
                        <button type="button" class="fs-eye-btn" data-toggle-password="new_password" aria-label="Show password">👁</button>
                    </div>
                    <div class="fs-strength">
                        <div class="fs-strength-bar"><div id="strengthFill" class="fs-strength-fill"></div></div>
                        <span id="strengthLabel" class="fs-strength-label"></span>
                    </div>
                    @error('password')<span class="fs-error-text">{{ $message }}</span>@enderror
                </div>

                <div class="fs-field" style="margin-bottom:20px;">
                    <label class="fs-label" for="new_password_confirmation">Confirm New Password</label>
                    <input id="new_password_confirmation" name="password_confirmation" type="password" required class="fs-input">
                </div>

                <button type="submit" class="fs-btn fs-btn-primary fs-btn-block">Update password</button>
            </form>
        </section>
    </div>

    {{-- security audit log --}}
    <section class="fs-card fs-mt-5">
        <h2 class="fs-section-title">Account Security Log</h2>
        @forelse($recentLogs as $log)
            <div class="fs-log-row">
                <div>
                    <strong style="text-transform:capitalize;">{{ str_replace('_', ' ', $log->event_type) }}</strong>
                    <span style="color:#94a3b8;font-size:12px;margin-left:8px;">{{ $log->ip_address ?? 'local' }}</span>
                </div>
                <span style="font-size:12px;color:#64748b;">{{ $log->created_at?->format('M j, Y H:i') }}</span>
            </div>
        @empty
            <p style="font-size:13px;color:#64748b;margin:0;">No security events yet.</p>
        @endforelse
    </section>
@endsection
