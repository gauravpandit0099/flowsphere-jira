<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — FlowSphere</title>
    <link rel="stylesheet" href="{{ asset('css/flowsphere.css') }}">
</head>
<body>
    @php
        $authUser = auth()->user();
        $isDashboard = request()->routeIs('workspace.home');
        $isBoard = request()->routeIs('board.*');
    @endphp

    {{-- top navigation bar --}}
    <header class="fs-topnav">
        <div class="fs-topnav-group">
            <a href="{{ route('workspace.home') }}" style="display:flex;align-items:center;gap:10px;flex-shrink:0;">
                <span class="fs-logo-mark">FS</span>
                <span style="font-weight:800;font-size:15px;letter-spacing:0.04em;">FLOWSPHERE</span>
            </a>

            <nav class="fs-nav-links" aria-label="Main navigation">
                <a href="{{ route('workspace.home') }}" class="fs-nav-link {{ $isDashboard ? 'is-active' : '' }}">Dashboard</a>

                @if($isDashboard)
                    <a href="#workQueueSection" class="fs-nav-link">My Work</a>

                    <div class="fs-menu-wrap">
                        <button type="button" class="fs-nav-link fs-nav-trigger" data-dropdown-toggle="projectsMenu">
                            Projects <span style="font-size:10px;">▾</span>
                        </button>
                        <div id="projectsMenu" class="fs-dropdown fs-dropdown-wide">
                            <div class="fs-dropdown-header" style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-size:11px;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#6c7d89;">Your Projects</span>
                                <button type="button" class="fs-link" style="border:0;background:none;font-size:12px;cursor:pointer;padding:0;" data-open-modal="projectModal">+ New</button>
                            </div>
                            <button type="button" class="fs-dropdown-item" data-select-project="">
                                <span class="fs-dot" style="background:#132836;"></span> All Projects
                            </button>
                            <div id="navProjectList"></div>
                        </div>
                    </div>
                @endif

                <a href="{{ route('board.index') }}" class="fs-nav-link {{ $isBoard ? 'is-active' : '' }}">Board</a>
                <span class="fs-nav-link is-soon" title="Coming in next module">Backlog</span>
                <span class="fs-nav-link is-soon" title="Coming in next module">Timeline</span>
                <a href="{{ route('profile.show') }}" class="fs-nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}">Profile</a>
            </nav>
        </div>

        <div style="display:flex;align-items:center;gap:9px;flex-shrink:0;">
            @if($isDashboard)
                <button type="button" class="fs-search-trigger" data-open-cmd>
                    <span>⌕ Search...</span>
                    <kbd>Ctrl+K</kbd>
                </button>

                <button type="button" class="fs-btn fs-btn-primary fs-btn-sm fs-nav-create" data-open-modal="itemModal">
                    + Create
                </button>

                {{-- notifications dropdown --}}
                <div class="fs-menu-wrap">
                    <button type="button" class="fs-icon-btn" data-dropdown-toggle="notifMenu" aria-label="Notifications">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/>
                            <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>
                        </svg>
                        <span id="notifBadge" class="fs-notif-badge" style="display:none;">0</span>
                    </button>
                    <div id="notifMenu" class="fs-dropdown fs-dropdown-notif">
                        <div class="fs-dropdown-header" style="display:flex;justify-content:space-between;align-items:center;">
                            <span style="font-size:12px;font-weight:800;color:#11212c;">Notifications</span>
                            <button type="button" id="markAllReadBtn" class="fs-link" style="border:0;background:none;font-size:11px;cursor:pointer;padding:0;">Mark all read</button>
                        </div>
                        <div id="notifList" style="max-height:290px;overflow-y:auto;"></div>
                    </div>
                </div>
            @endif

            <button type="button" id="mobileNavBtn" class="fs-mobile-toggle" aria-label="Toggle navigation">☰</button>

            <div class="fs-menu-wrap">
                <button type="button" id="userMenuBtn" class="fs-menu-btn" aria-label="Account menu">
                    <span class="fs-avatar" style="background:{{ $authUser->avatar_color ?? '#132836' }};">
                        @if($authUser->avatar_url)
                            <img src="{{ $authUser->avatar_url }}" alt="{{ $authUser->name }}">
                        @else
                            {{ $authUser->initials }}
                        @endif
                    </span>
                </button>

                <div id="userDropdown" class="fs-dropdown">
                    <div class="fs-dropdown-header">
                        <div style="font-size:13px;font-weight:700;color:#11212c;">{{ $authUser->name }}</div>
                        <div style="font-size:12px;color:#6c7d89;word-break:break-all;">{{ $authUser->email }}</div>
                    </div>
                    <a href="{{ route('workspace.home') }}" class="fs-dropdown-item">▦ &nbsp;Dashboard</a>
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
        <a href="{{ route('workspace.home') }}" class="fs-nav-link {{ $isDashboard ? 'is-active' : '' }}">Dashboard</a>
        <a href="{{ route('board.index') }}" class="fs-nav-link {{ $isBoard ? 'is-active' : '' }}">Board</a>
        @if($isDashboard)
            <a href="#workQueueSection" class="fs-nav-link">My Work</a>
            <button type="button" class="fs-dropdown-item" data-open-modal="projectModal">+ New Project</button>
            <button type="button" class="fs-dropdown-item" data-open-modal="itemModal">+ Create Work Item</button>
            <button type="button" class="fs-dropdown-item" data-open-cmd>⌕ Quick Search</button>
        @endif
        <a href="{{ route('profile.show') }}" class="fs-nav-link {{ request()->routeIs('profile.*') ? 'is-active' : '' }}">Profile &amp; Security</a>
    </nav>

    {{-- secondary context sub-bar --}}
    <div class="fs-subnav">
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            @if($isDashboard)
                <label style="display:inline-flex;align-items:center;gap:7px;color:#516470;">
                    <span style="font-size:11px;text-transform:uppercase;letter-spacing:0.08em;font-weight:800;">Filter</span>
                    <select id="projectFilterSelect" class="fs-select-compact">
                        <option value="">All Projects</option>
                    </select>
                </label>
                <span class="fs-pill fs-pill-slate">Dashboard View</span>
            @elseif($isBoard)
                <span class="fs-pill">Interactive Board</span>
                <span style="color:#6c7d89;">Drag cards across columns or reorder vertically</span>
            @else
                <span class="fs-pill">Account Settings</span>
                <span style="color:#6c7d89;">Signed in as <strong style="color:#11212c;">{{ $authUser->name }}</strong></span>
            @endif
        </div>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span class="fs-pill fs-pill-emerald">Account Active</span>
            <span class="fs-pill">Only Your Work</span>
        </div>
    </div>

    @include('components.toast')
    <div id="dynamicToastWrap" class="fs-toast-wrap" role="status" aria-live="polite"></div>

    <main class="fs-container">
        @if($errors->any())
            <div class="fs-alert fs-alert-error" role="alert">
                <span>{{ $errors->first() }}</span>
            </div>
        @endif
        @yield('content')
    </main>

    {{-- quick search command modal --}}
    <div id="cmdModal" class="fs-modal-backdrop">
        <div class="fs-modal">
            <div style="padding:14px 16px;border-bottom:1px solid #eceae2;display:flex;align-items:center;gap:10px;">
                <span style="color:#7c8d99;">⌕</span>
                <input id="cmdInput" type="text" placeholder="Search projects or issue keys (e.g. FS-1)..." style="flex:1;border:0;outline:none;font-size:14px;font-family:inherit;color:#11212c;">
                <button type="button" data-close-cmd class="fs-btn fs-btn-ghost fs-btn-sm">ESC</button>
            </div>
            <div id="cmdResults" style="padding:8px;max-height:340px;overflow-y:auto;">
                <a href="{{ route('workspace.home') }}" class="fs-dropdown-item">▦ &nbsp;Dashboard</a>
                <a href="{{ route('profile.show') }}" class="fs-dropdown-item">⚙ &nbsp;Profile &amp; Security</a>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/fs-select.js') }}"></script>
    <script src="{{ asset('js/fs-date.js') }}"></script>
    <script src="{{ asset('js/flowsphere.js') }}"></script>
    @stack('scripts')
</body>
</html>
