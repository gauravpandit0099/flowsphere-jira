<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FlowSphere') — Work Tracker</title>
    <link rel="stylesheet" href="{{ asset('css/flowsphere.css') }}">
</head>
<body>
    <div class="fs-auth-shell">
        {{-- auth showcase panel --}}
        <aside class="fs-auth-showcase">
            <div class="fs-orb fs-orb-a"></div>
            <div class="fs-orb fs-orb-b"></div>

            <a href="{{ route('login') }}" style="display:flex;align-items:center;gap:12px;position:relative;z-index:2;">
                <span class="fs-logo-mark">FS</span>
                <div>
                    <div style="font-weight:800;font-size:18px;letter-spacing:-0.02em;line-height:1.1;">FlowSphere</div>
                    <div style="font-size:11px;color:rgba(224,231,255,0.75);">Modern Work Tracker</div>
                </div>
            </a>

            <div class="fs-showcase-stage">
                <div class="fs-float-chip fs-float-chip-top">
                    <span style="width:8px;height:8px;border-radius:999px;background:#34d399;display:inline-block;"></span>
                    Isolated &amp; Secure Auth
                </div>

                <div class="fs-preview-card" data-tilt-card>
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <div style="font-size:11px;font-weight:700;color:#4f46e5;text-transform:uppercase;letter-spacing:0.05em;">Workspace Preview</div>
                            <div style="font-size:16px;font-weight:800;margin-top:2px;">Sprint Flow • 72%</div>
                        </div>
                        <div style="width:44px;height:44px;border-radius:14px;background:var(--fs-grad);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:13px;">72%</div>
                    </div>

                    <div class="fs-mini-stats">
                        <div class="fs-mini-stat"><small>TO DO</small><strong>4</strong></div>
                        <div class="fs-mini-stat is-indigo"><small>ACTIVE</small><strong>3</strong></div>
                        <div class="fs-mini-stat is-emerald"><small>DONE</small><strong>11</strong></div>
                    </div>

                    <div class="fs-progress-track">
                        <div class="fs-progress-fill" style="width:72%;"></div>
                    </div>
                </div>

                <div class="fs-float-chip fs-float-chip-bottom">
                    <span style="color:#38bdf8;">⚡</span> Powered by Laravel 13 + MySQL
                </div>
            </div>

            <div style="position:relative;z-index:2;max-width:440px;">
                <h2 style="margin:0 0 8px;font-size:30px;font-weight:800;line-height:1.15;letter-spacing:-0.025em;">
                    @yield('showcase_heading', 'Plan clearly. Ship with momentum.')
                </h2>
                <p style="margin:0;font-size:14px;color:rgba(224,231,255,0.8);line-height:1.55;">
                    @yield('showcase_text', 'Full-width boards, smart sprints, and clean per-user security — built entirely on Laravel.')
                </p>
            </div>
        </aside>

        {{-- auth form panel --}}
        <main class="fs-auth-pane">
            <div class="fs-auth-card {{ $errors->any() ? 'has-errors' : '' }}">
                @include('components.alert')
                @yield('content')
            </div>
        </main>
    </div>

    <script src="{{ asset('js/flowsphere.js') }}"></script>
</body>
</html>
