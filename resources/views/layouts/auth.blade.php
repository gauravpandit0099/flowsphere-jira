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
        {{-- dark curved showcase panel --}}
        <aside class="fs-auth-showcase">
            {{-- subtle geometric workflow background --}}
            <svg class="fs-showcase-bg" viewBox="0 0 800 900" fill="none" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
                <g stroke="#b8ced9" stroke-width="1">
                    <rect x="460" y="95" width="130" height="86" rx="14"/>
                    <rect x="615" y="135" width="130" height="86" rx="14"/>
                    <rect x="495" y="220" width="150" height="92" rx="14"/>
                    <rect x="425" y="560" width="155" height="95" rx="14"/>
                    <rect x="605" y="520" width="145" height="100" rx="14"/>
                    <circle cx="525" cy="405" r="54"/>
                    <circle cx="525" cy="405" r="24"/>
                    <path d="M590 138 H615 M560 181 V220 M645 266 H680 V520 M525 312 V351 M525 459 V560 M580 607 H605" stroke-dasharray="5 6"/>
                    <line x1="482" y1="126" x2="548" y2="126"/>
                    <line x1="482" y1="146" x2="528" y2="146"/>
                    <line x1="636" y1="166" x2="710" y2="166"/>
                    <line x1="636" y1="186" x2="684" y2="186"/>
                    <line x1="518" y1="254" x2="612" y2="254"/>
                    <line x1="518" y1="274" x2="582" y2="274"/>
                </g>
            </svg>

            {{-- top bar inside showcase --}}
            <div class="fs-showcase-top">
                <a href="{{ route('login') }}" class="fs-showcase-brand">
                    <span class="fs-logo-outline">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="6" height="16" rx="1.5"/>
                            <rect x="11" y="4" width="4.5" height="11" rx="1.5"/>
                            <rect x="17.5" y="4" width="3.5" height="14" rx="1.5"/>
                        </svg>
                    </span>
                    <div>
                        <strong>FLOWSPHERE</strong>
                        <span>Project Workspace</span>
                    </div>
                </a>

                <span class="fs-micro-rule-label">Work Platform</span>
            </div>

            {{-- editorial hero copy --}}
            <div class="fs-showcase-body">
                <div class="fs-env-badge">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                    @yield('showcase_badge', 'Role-Based Workspace')
                </div>

                <h2 class="fs-showcase-heading">
                    @yield('showcase_line_1', 'Plan every sprint.')
                    <span>@yield('showcase_line_2', 'Deliver with clarity.')</span>
                </h2>

                <p class="fs-showcase-copy">
                    @yield('showcase_text', 'A centralized workspace for managing projects, epics, issues, sprints, boards, and team collaboration in one place.')
                </p>

                <span class="fs-micro-rule-label">@yield('showcase_meta', 'Structured Issue Tracking')</span>
            </div>

            <div style="position:relative;z-index:3;">
                <span class="fs-micro-rule-label">FlowSphere Workspace</span>
            </div>

            {{-- sweeping convex arc divider --}}
            <svg class="fs-curve-divider" viewBox="0 0 100 1000" preserveAspectRatio="none" aria-hidden="true">
                <path d="M100 0 C22 250, 22 750, 100 1000 L100 0 Z" fill="#f6f2e9"/>
            </svg>
        </aside>

        {{-- right warm ivory form pane --}}
        <main class="fs-auth-pane">
            <a href="{{ route('login') }}" class="fs-mobile-brand">
                <span class="fs-logo-mark">FS</span>
                <span style="font-weight:800;font-size:16px;letter-spacing:0.04em;color:#11212c;">FLOWSPHERE</span>
            </a>

            <div class="fs-auth-card {{ $errors->any() ? 'has-errors' : '' }}">
                <div class="fs-card-badge-row">
                    <div class="fs-card-brand">
                        <span class="fs-logo-mark">FS</span>
                        <strong>FlowSphere</strong>
                    </div>
                    <span class="fs-card-pill">
                        <span class="fs-card-pill-dot"></span>
                        @yield('card_pill', 'Private Workspace')
                    </span>
                </div>

                <div class="fs-ajax-alert" data-ajax-alert>@if($errors->any())<div class="fs-alert fs-alert-error" role="alert"><span>{{ $errors->first() }}</span></div>@endif</div>

                @yield('content')

                <div class="fs-card-footer-line">FlowSphere Workspace</div>
            </div>
        </main>
    </div>

    <script src="{{ asset('js/flowsphere.js') }}"></script>
</body>
</html>
