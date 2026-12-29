<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Workspace') — FlowSphere</title>
    <link rel="stylesheet" href="{{ asset('css/flowsphere.css') }}">
</head>
<body>
    @php($authUser = auth()->user())

    {{-- top navigation bar --}}
    <header class="fs-topnav">
        <div class="fs-topnav-group">
            <a href="{{ route('workspace.home') }}" style="display:flex;align-items:center;gap:10px;flex-shrink:0;">
                <span class="fs-logo-mark">FS</span>
                <span style="font-weight:800;font-size:16px;letter-spacing:-0.02em;">FlowSphere</span>
            </a>

            <nav class="fs-nav-links" aria-label="Main navigation">
                <a href="{{ route('workspace.home') }}" class="fs-nav-link {{ request()->routeIs('workspace.home') ? 'is-active' : '' }}">For You</a>
                <a href="{{ route('profile.show') }}" class="fs-nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}">Profile &amp; Security</a>
                <span class="fs-nav-link is-soon" title="Coming in next module">Projects</span>
                <span class="fs-nav-link is-soon" title="Coming in next module">Board</span>
                <span class="fs-nav-link is-soon" title="Coming in next module">Backlog</span>
                <span class="fs-nav-link is-soon" title="Coming in next module">Timeline</span>
            </nav>
        </div>

        <div style="display:flex;align-items:center;gap:10px;flex-shrink:0;">
            <button type="button" class="fs-search-trigger" data-open-cmd>
                <span>⌕ Quick jump</span>
                <kbd>Ctrl+K</kbd>
            </button>

            <button type="button" id="mobileNavBtn" class="fs-mobile-toggle" aria-label="Toggle navigation">☰</button>

            <div class="fs-menu-wrap">
                <button type="button" id="userMenuBtn" class="fs-menu-btn" aria-label="Account menu">
                    <span class="fs-avatar" style="background:{{ $authUser->avatar_color ?? '#0f766e' }};">
                        @if($authUser->avatar_url)
                            <img src="{{ $authUser->avatar_url }}" alt="{{ $authUser->name }}">
                        @else
                            {{ $authUser->initials }}
                        @endif
                    </span>
                </button>

                <div id="userDropdown" class="fs-dropdown">
                    <div class="fs-dropdown-header">
                        <div style="font-size:13px;font-weight:700;color:#111817;">{{ $authUser->name }}</div>
                        <div style="font-size:12px;color:#657570;word-break:break-all;">{{ $authUser->email }}</div>
                    </div>
                    <a href="{{ route('workspace.home') }}" class="fs-dropdown-item">▦ &nbsp;For You</a>
                    <a href="{{ route('profile.show') }}" class="fs-dropdown-item">⚙ &nbsp;Profile &amp; Security</a>
                    <form method="POST" action="{{ route('logout') }}" style="margin-top:4px;">
                        @csrf
                        <button type="submit" class="fs-dropdown-item is-danger">↩ &nbsp;Sign out</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    {{-- mobile navigation drawer --}}
    <nav id="mobileNavDrawer" class="fs-mobile-drawer" aria-label="Mobile navigation">
        <a href="{{ route('workspace.home') }}" class="fs-nav-link {{ request()->routeIs('workspace.home') ? 'is-active' : '' }}">For You</a>
        <a href="{{ route('profile.show') }}" class="fs-nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}">Profile &amp; Security</a>
        <span class="fs-nav-link is-soon">Projects (next)</span>
        <span class="fs-nav-link is-soon">Board (next)</span>
    </nav>

    {{-- secondary context bar --}}
    <div class="fs-subnav">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <span class="fs-pill">Workspace Ready</span>
            <span style="color:#657570;">Signed in as <strong style="color:#111817;">{{ $authUser->name }}</strong></span>
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span class="fs-pill fs-pill-emerald">Account Active</span>
            <span class="fs-pill fs-pill-amber">Auth Module</span>
        </div>
    </div>

    @include('components.toast')

    <main class="fs-container">
        @if($errors->any())
            <div class="fs-alert fs-alert-error" role="alert">
                <span>{{ $errors->first() }}</span>
            </div>
        @endif
        @yield('content')
    </main>

    {{-- command search modal --}}
    <div id="cmdModal" class="fs-modal-backdrop">
        <div class="fs-modal">
            <div style="padding:14px 16px;border-bottom:1px solid #eef2ef;display:flex;align-items:center;gap:10px;">
                <span style="color:#8a9994;">⌕</span>
                <input id="cmdInput" type="text" placeholder="Jump to workspace or profile..." style="flex:1;border:0;outline:none;font-size:14px;font-family:inherit;">
                <button type="button" data-close-cmd class="fs-btn fs-btn-ghost fs-btn-sm">ESC</button>
            </div>
            <div style="padding:8px;">
                <a href="{{ route('workspace.home') }}" class="fs-dropdown-item">▦ &nbsp;For You (Workspace Home)</a>
                <a href="{{ route('profile.show') }}" class="fs-dropdown-item">⚙ &nbsp;Profile &amp; Security Settings</a>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/flowsphere.js') }}"></script>
</body>
</html>
