@extends('layouts.app')

@section('title', 'For You')

@section('content')
    {{-- workspace hero banner --}}
    <section class="fs-hero">
        <div>
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#7dd3fc;">
                {{ now()->format('l, M j') }} • Personal Workspace
            </div>
            <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ $user->name }}</h1>
            <p>Your FlowSphere authentication layer is live and secured with MySQL, Sanctum API tokens, and audit logging.</p>
        </div>
        <div style="display:flex;gap:12px;flex-wrap:wrap;">
            <a href="{{ route('profile.show') }}" class="fs-btn" style="background:#fff;color:#3730a3;box-shadow:0 12px 24px -10px rgba(0,0,0,0.35);">
                Edit Profile &amp; Security →
            </a>
        </div>
    </section>

    <div class="fs-grid-bento fs-mt-5">
        {{-- account overview card --}}
        <section class="fs-card fs-card-hover">
            <h2 class="fs-section-title">Your Account Overview</h2>
            <div style="display:flex;align-items:center;gap:18px;flex-wrap:wrap;margin-bottom:20px;">
                <span class="fs-avatar fs-avatar-lg" style="background:{{ $user->avatar_color }};">
                    @if($user->avatar_url)
                        <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
                    @else
                        {{ $user->initials }}
                    @endif
                </span>
                <div>
                    <div style="font-size:20px;font-weight:800;">{{ $user->name }}</div>
                    <div style="font-size:13px;color:#64748b;margin:2px 0 8px;">
                        {{ '@' . $user->username }} • {{ $user->email }}
                    </div>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;">
                        <span class="fs-pill fs-pill-emerald">Status: {{ ucfirst($user->account_status) }}</span>
                        @if($user->job_title)
                            <span class="fs-pill">{{ $user->job_title }}</span>
                        @endif
                        <span class="fs-pill fs-pill-slate">Timezone: {{ $user->timezone }}</span>
                    </div>
                </div>
            </div>

            <div class="fs-grid-2">
                <div class="fs-log-row">
                    <span style="color:#64748b;">Last Sign-In</span>
                    <strong>{{ $user->last_login_at ? $user->last_login_at->diffForHumans() : 'First session' }}</strong>
                </div>
                <div class="fs-log-row">
                    <span style="color:#64748b;">Email Alerts</span>
                    <strong>{{ $user->notify_by_email ? 'Enabled' : 'Muted' }}</strong>
                </div>
            </div>
        </section>

        {{-- recent security activity --}}
        <section class="fs-card">
            <h2 class="fs-section-title">Recent Security Activity</h2>
            @forelse($recentLogs as $log)
                <div class="fs-log-row">
                    <div>
                        <strong style="text-transform:capitalize;">{{ str_replace('_', ' ', $log->event_type) }}</strong>
                        <div style="font-size:11px;color:#94a3b8;">{{ $log->ip_address ?? 'local' }}</div>
                    </div>
                    <span style="font-size:12px;color:#64748b;white-space:nowrap;">{{ $log->created_at?->diffForHumans() }}</span>
                </div>
            @empty
                <p style="font-size:13px;color:#64748b;margin:0;">No activity recorded yet.</p>
            @endforelse
        </section>
    </div>

    <section class="fs-card fs-mt-5">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
            <div>
                <h2 class="fs-section-title" style="margin-bottom:4px;">Next Module Ready</h2>
                <p style="margin:0;font-size:13px;color:#64748b;">
                    Auth (web sessions + Sanctum REST API + password reset + profile + audit logs) is complete. Next up: <strong>Projects, Members &amp; Roles</strong>.
                </p>
            </div>
            <span class="fs-pill">Phase 1 • Auth Done ✓</span>
        </div>
    </section>
@endsection
