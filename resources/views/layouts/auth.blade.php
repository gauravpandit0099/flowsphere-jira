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
    @include('components.toast')

    <div class="fs-auth-shell">
        {{-- auth showcase panel --}}
        <aside class="fs-auth-showcase">
            <div class="fs-orb fs-orb-a"></div>
            <div class="fs-orb fs-orb-b"></div>

            <a href="{{ route('login') }}" style="display:flex;align-items:center;gap:11px;position:relative;z-index:2;width:fit-content;">
                <span class="fs-logo-mark">FS</span>
                <div>
                    <div style="font-weight:800;font-size:17px;letter-spacing:-0.02em;line-height:1.1;">FlowSphere</div>
                    <div style="font-size:11px;color:rgba(209,250,229,0.72);">Project &amp; Issue Tracker</div>
                </div>
            </a>

            <div class="fs-showcase-stage">
                <div class="fs-float-chip fs-float-chip-top">
                    <span style="width:7px;height:7px;border-radius:999px;background:#34d399;display:inline-block;"></span>
                    Role-Based Access
                </div>

                <div class="fs-feature-card" data-tilt-card>
                    <div class="fs-hierarchy-strip" aria-label="Work item hierarchy">
                        <span class="fs-h-chip">Projects</span>
                        <span class="fs-h-arrow">›</span>
                        <span class="fs-h-chip">Epics</span>
                        <span class="fs-h-arrow">›</span>
                        <span class="fs-h-chip">Issues</span>
                        <span class="fs-h-arrow">›</span>
                        <span class="fs-h-chip">Subtasks</span>
                    </div>

                    <div class="fs-cap-list">
                        <div class="fs-cap-item">
                            <span class="fs-cap-icon is-teal">◫</span>
                            <div>
                                <strong>Scrum &amp; Kanban Boards</strong>
                                <span>Move issues across workflow stages and manage active sprints effortlessly.</span>
                            </div>
                        </div>

                        <div class="fs-cap-item">
                            <span class="fs-cap-icon is-amber">◉</span>
                            <div>
                                <strong>Scoped Project Collaboration</strong>
                                <span>Assign work to project members, mention teammates, and discuss in comments.</span>
                            </div>
                        </div>

                        <div class="fs-cap-item">
                            <span class="fs-cap-icon is-emerald">◷</span>
                            <div>
                                <strong>Complete Activity &amp; History</strong>
                                <span>Track every status move, field update, and due date in one reliable timeline.</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="fs-float-chip fs-float-chip-bottom">
                    <span>✦</span> Projects • Sprints • Backlog
                </div>
            </div>

            <div style="position:relative;z-index:2;max-width:460px;">
                <h2 style="margin:0 0 8px;font-size:27px;font-weight:800;line-height:1.18;letter-spacing:-0.025em;">
                    @yield('showcase_heading', 'Organize every project, sprint, and task.')
                </h2>
                <p style="margin:0;font-size:13.5px;color:rgba(230,245,241,0.8);line-height:1.55;">
                    @yield('showcase_text', 'Plan backlogs, assign issues to project members, track stage progress, and keep every update neatly documented.')
                </p>
            </div>
        </aside>

        {{-- auth form panel --}}
        <main class="fs-auth-pane">
            <a href="{{ route('login') }}" class="fs-mobile-brand">
                <span class="fs-logo-mark">FS</span>
                <span style="font-weight:800;font-size:17px;letter-spacing:-0.02em;color:#111817;">FlowSphere</span>
            </a>

            <div class="fs-auth-card {{ $errors->any() ? 'has-errors' : '' }}">
                <div class="fs-ajax-alert" data-ajax-alert>@if($errors->any())<div class="fs-alert fs-alert-error" role="alert"><span>{{ $errors->first() }}</span></div>@endif</div>
                @yield('content')
            </div>
        </main>
    </div>

    <script src="{{ asset('js/flowsphere.js') }}"></script>
</body>
</html>
