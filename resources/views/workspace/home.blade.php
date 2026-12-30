@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    {{-- dashboard hero banner --}}
    <section class="fs-hero">
        <div>
            <div style="font-size:10.5px;font-weight:800;text-transform:uppercase;letter-spacing:0.14em;color:#b8ced9;">
                {{ now()->format('l, M j, Y') }} • Personal Workspace
            </div>
            <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ $user->name }}</h1>
            <p id="heroSummary">Loading your workspace summary...</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
            <button type="button" class="fs-btn" style="background:rgba(255,255,255,0.12);color:#fff;border:1px solid rgba(255,255,255,0.22);" data-open-modal="projectModal">
                + New Project
            </button>
            <button type="button" class="fs-btn" style="background:#fff;color:#132836;box-shadow:0 12px 24px -10px rgba(0,0,0,0.35);" data-open-modal="itemModal">
                + Create Work Item
            </button>
        </div>
    </section>

    {{-- interactive kpi cards --}}
    <section class="fs-kpi-grid fs-mt-5" aria-label="Workspace metrics">
        <button type="button" class="fs-kpi-card" data-kpi-stage="all">
            <span class="fs-kpi-label">Open Work</span>
            <strong id="kpiOpen" class="fs-kpi-value">0</strong>
            <span id="kpiTotalNote" class="fs-kpi-note">0 total items</span>
        </button>

        <button type="button" class="fs-kpi-card" data-kpi-stage="in_progress">
            <span class="fs-kpi-label">In Progress</span>
            <strong id="kpiInProgress" class="fs-kpi-value" style="color:#1b4f72;">0</strong>
            <span class="fs-kpi-note">Active right now</span>
        </button>

        <button type="button" class="fs-kpi-card" data-kpi-stage="due_soon">
            <span class="fs-kpi-label">Due Soon</span>
            <strong id="kpiDueSoon" class="fs-kpi-value" style="color:#b45309;">0</strong>
            <span id="kpiDueTodayNote" class="fs-kpi-note">0 due today</span>
        </button>

        <button type="button" class="fs-kpi-card" data-kpi-stage="done">
            <span class="fs-kpi-label">Completed</span>
            <strong id="kpiCompleted" class="fs-kpi-value" style="color:#0f766e;">0</strong>
            <span id="kpiRateNote" class="fs-kpi-note">0% completion</span>
        </button>
    </section>

    {{-- recent projects strip --}}
    <section class="fs-mt-5">
        <div class="fs-row-between" style="margin-bottom:10px;">
            <h2 class="fs-section-title" style="margin:0;">Your Projects</h2>
            <button type="button" class="fs-link" style="border:0;background:none;font-size:12.5px;cursor:pointer;" data-open-modal="projectModal">+ New Project</button>
        </div>
        <div id="projectsStrip" class="fs-projects-grid"></div>
    </section>

    {{-- main bento dashboard grid --}}
    <div class="fs-grid-bento fs-mt-5">
        {{-- interactive work queue --}}
        <section id="workQueueSection" class="fs-card">
            <div class="fs-row-between" style="flex-wrap:wrap;margin-bottom:14px;">
                <div>
                    <h2 class="fs-section-title" style="margin:0;">Work Queue</h2>
                    <span id="queueSubtitle" style="font-size:12px;color:#6c7d89;">Manage status, search, and add items directly from your dashboard</span>
                </div>
                <div class="fs-seg-tabs" id="scopeTabs">
                    <button type="button" class="fs-seg-btn is-active" data-scope="all">All</button>
                    <button type="button" class="fs-seg-btn" data-scope="assigned">Assigned</button>
                    <button type="button" class="fs-seg-btn" data-scope="created">Created</button>
                </div>
            </div>

            {{-- stage filter pills --}}
            <div id="stageTabs" class="fs-stage-tabs">
                <button type="button" class="fs-stage-pill is-active" data-stage="all">All <span data-count="all">0</span></button>
                <button type="button" class="fs-stage-pill" data-stage="todo">To Do <span data-count="todo">0</span></button>
                <button type="button" class="fs-stage-pill" data-stage="in_progress">In Progress <span data-count="in_progress">0</span></button>
                <button type="button" class="fs-stage-pill" data-stage="in_review">In Review <span data-count="in_review">0</span></button>
                <button type="button" class="fs-stage-pill" data-stage="done">Done <span data-count="done">0</span></button>
            </div>

            {{-- inline search and urgency filter --}}
            <div class="fs-queue-filters">
                <input id="queueSearch" type="text" class="fs-input" placeholder="Search by key (FS-1) or title..." style="flex:1;min-width:180px;">
                <select id="urgencyFilter" class="fs-select" style="width:auto;min-width:140px;">
                    <option value="all">All Priorities</option>
                    <option value="highest">Highest</option>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                    <option value="lowest">Lowest</option>
                </select>
            </div>

            <div id="queueList" class="fs-queue-list"></div>

            {{-- inline quick add bar --}}
            <form id="quickAddForm" class="fs-quick-add" novalidate>
                <select id="quickProjectId" name="project_id" class="fs-select" style="max-width:130px;"></select>
                <input id="quickTitle" name="title" type="text" class="fs-input" placeholder="+ Quick add a task title and press Enter..." style="flex:1;min-width:180px;">
                <select id="quickUrgency" name="urgency" class="fs-select" style="max-width:118px;">
                    <option value="medium">Medium</option>
                    <option value="high">High</option>
                    <option value="highest">Highest</option>
                    <option value="low">Low</option>
                    <option value="lowest">Lowest</option>
                </select>
                <button type="submit" class="fs-btn fs-btn-primary fs-btn-sm">Add</button>
            </form>
        </section>

        {{-- insights column --}}
        <div style="display:flex;flex-direction:column;gap:18px;">
            {{-- status distribution donut --}}
            <section class="fs-card">
                <h2 class="fs-section-title">Stage Breakdown</h2>
                <div class="fs-donut-wrap">
                    <div class="fs-donut-box">
                        <svg id="stageDonut" viewBox="0 0 120 120" class="fs-donut-svg"></svg>
                        <div class="fs-donut-center">
                            <strong id="donutRate">0%</strong>
                            <span>Done</span>
                        </div>
                    </div>
                    <div id="donutLegend" class="fs-donut-legend"></div>
                </div>
            </section>

            {{-- 7 day completion trend --}}
            <section class="fs-card">
                <div class="fs-row-between" style="margin-bottom:10px;">
                    <h2 class="fs-section-title" style="margin:0;">7-Day Completions</h2>
                    <span id="trendTotalBadge" class="fs-pill fs-pill-slate">0 done</span>
                </div>
                <div id="trendChart" class="fs-trend-chart"></div>
            </section>

            {{-- upcoming deadlines --}}
            <section class="fs-card">
                <h2 class="fs-section-title">Upcoming Deadlines</h2>
                <div id="upcomingList"></div>
            </section>
        </div>
    </div>

    {{-- create project modal --}}
    <div id="projectModal" class="fs-modal-backdrop" data-modal>
        <div class="fs-modal fs-modal-pad">
            <div class="fs-row-between" style="margin-bottom:14px;">
                <h3 style="margin:0;font-size:17px;font-weight:800;">Create New Project</h3>
                <button type="button" class="fs-toast-close" style="color:#445663;font-size:22px;" data-close-modal="projectModal">×</button>
            </div>
            <div class="fs-ajax-alert" id="projectModalAlert"></div>

            <form id="createProjectForm" novalidate>
                <div class="fs-form-grid-2">
                    <div class="fs-field">
                        <label class="fs-label" for="projTitle">Project Name</label>
                        <input id="projTitle" name="title" type="text" class="fs-input" placeholder="e.g. Shop App" required>
                        <span class="fs-error-text" data-err="title"></span>
                    </div>
                    <div class="fs-field">
                        <label class="fs-label" for="projCode">Project Key</label>
                        <input id="projCode" name="code" type="text" class="fs-input" placeholder="e.g. SHOP" maxlength="8" style="text-transform:uppercase;" required>
                        <span class="fs-error-text" data-err="code"></span>
                    </div>
                </div>

                <div class="fs-form-grid-2">
                    <div class="fs-field">
                        <label class="fs-label" for="projStyle">Board Style</label>
                        <select id="projStyle" name="board_style" class="fs-select">
                            <option value="scrum">Scrum</option>
                            <option value="kanban">Kanban</option>
                        </select>
                    </div>
                    <div class="fs-field">
                        <label class="fs-label" for="projColor">Accent Color</label>
                        <select id="projColor" name="accent_color" class="fs-select">
                            <option value="#132836">Deep Slate</option>
                            <option value="#0f766e">Pine Teal</option>
                            <option value="#b45309">Warm Amber</option>
                            <option value="#334155">Graphite</option>
                            <option value="#9f1239">Burgundy</option>
                        </select>
                    </div>
                </div>

                <div class="fs-field">
                    <label class="fs-label" for="projDesc">Description</label>
                    <textarea id="projDesc" name="description" rows="2" class="fs-textarea" placeholder="Brief summary of this project (optional)"></textarea>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
                    <button type="button" class="fs-btn fs-btn-ghost fs-btn-sm" data-close-modal="projectModal">Cancel</button>
                    <button type="submit" class="fs-btn fs-btn-primary fs-btn-sm">Create Project →</button>
                </div>
            </form>
        </div>
    </div>

    {{-- create work item modal --}}
    <div id="itemModal" class="fs-modal-backdrop" data-modal>
        <div class="fs-modal fs-modal-pad">
            <div class="fs-row-between" style="margin-bottom:14px;">
                <h3 style="margin:0;font-size:17px;font-weight:800;">Create Work Item</h3>
                <button type="button" class="fs-toast-close" style="color:#445663;font-size:22px;" data-close-modal="itemModal">×</button>
            </div>
            <div class="fs-ajax-alert" id="itemModalAlert"></div>

            <form id="createItemForm" novalidate>
                <div class="fs-form-grid-2">
                    <div class="fs-field">
                        <label class="fs-label" for="itemProject">Project</label>
                        <select id="itemProject" name="project_id" class="fs-select" required></select>
                        <span class="fs-error-text" data-err="project_id"></span>
                    </div>
                    <div class="fs-field">
                        <label class="fs-label" for="itemKind">Type</label>
                        <select id="itemKind" name="kind" class="fs-select">
                            <option value="task">Task</option>
                            <option value="story">Story</option>
                            <option value="bug">Bug</option>
                            <option value="epic">Epic</option>
                        </select>
                    </div>
                </div>

                <div class="fs-field">
                    <label class="fs-label" for="itemTitle">Title</label>
                    <input id="itemTitle" name="title" type="text" class="fs-input" placeholder="Short clear summary..." required>
                    <span class="fs-error-text" data-err="title"></span>
                </div>

                <div class="fs-form-grid-2">
                    <div class="fs-field">
                        <label class="fs-label" for="itemStage">Stage</label>
                        <select id="itemStage" name="stage" class="fs-select">
                            <option value="todo">To Do</option>
                            <option value="backlog">Backlog</option>
                            <option value="in_progress">In Progress</option>
                            <option value="in_review">In Review</option>
                            <option value="done">Done</option>
                        </select>
                    </div>
                    <div class="fs-field">
                        <label class="fs-label" for="itemUrgency">Priority</label>
                        <select id="itemUrgency" name="urgency" class="fs-select">
                            <option value="medium">Medium</option>
                            <option value="highest">Highest</option>
                            <option value="high">High</option>
                            <option value="low">Low</option>
                            <option value="lowest">Lowest</option>
                        </select>
                    </div>
                </div>

                <div class="fs-form-grid-2">
                    <div class="fs-field">
                        <label class="fs-label" for="itemDue">Due Date</label>
                        <input id="itemDue" name="due_on" type="date" class="fs-input">
                    </div>
                    <div class="fs-field">
                        <label class="fs-label" for="itemPoints">Story Points</label>
                        <input id="itemPoints" name="estimate_points" type="number" min="1" max="100" class="fs-input" placeholder="e.g. 3">
                    </div>
                </div>

                <div class="fs-field">
                    <label class="fs-label" for="itemDetails">Details</label>
                    <textarea id="itemDetails" name="details" rows="2" class="fs-textarea" placeholder="Add context, notes, or checklist (optional)"></textarea>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
                    <button type="button" class="fs-btn fs-btn-ghost fs-btn-sm" data-close-modal="itemModal">Cancel</button>
                    <button type="submit" class="fs-btn fs-btn-primary fs-btn-sm">Create Item →</button>
                </div>
            </form>
        </div>
    </div>

    {{-- slide over item detail drawer --}}
    <div id="drawerBackdrop" class="fs-drawer-backdrop"></div>
    <aside id="itemDrawer" class="fs-drawer" aria-label="Work item details">
        <div class="fs-row-between" style="padding-bottom:14px;border-bottom:1px solid #eceae2;">
            <div>
                <span id="drawerCode" class="fs-item-code">FS-1</span>
                <span id="drawerProject" style="font-size:12px;color:#6c7d89;margin-left:8px;"></span>
            </div>
            <button type="button" id="closeDrawerBtn" class="fs-toast-close" style="color:#445663;font-size:22px;">×</button>
        </div>

        <form id="drawerEditForm" style="display:flex;flex-direction:column;gap:12px;margin-top:16px;flex:1;" novalidate>
            <input type="hidden" id="drawerItemId">

            <div>
                <label class="fs-label" for="drawerTitle">Title</label>
                <input id="drawerTitle" name="title" type="text" class="fs-input" required>
            </div>

            <div class="fs-form-grid-2">
                <div>
                    <label class="fs-label" for="drawerStage">Stage</label>
                    <select id="drawerStage" name="stage" class="fs-select">
                        <option value="backlog">Backlog</option>
                        <option value="todo">To Do</option>
                        <option value="in_progress">In Progress</option>
                        <option value="in_review">In Review</option>
                        <option value="done">Done</option>
                    </select>
                </div>
                <div>
                    <label class="fs-label" for="drawerUrgency">Priority</label>
                    <select id="drawerUrgency" name="urgency" class="fs-select">
                        <option value="highest">Highest</option>
                        <option value="high">High</option>
                        <option value="medium">Medium</option>
                        <option value="low">Low</option>
                        <option value="lowest">Lowest</option>
                    </select>
                </div>
            </div>

            <div class="fs-form-grid-2">
                <div>
                    <label class="fs-label" for="drawerKind">Type</label>
                    <select id="drawerKind" name="kind" class="fs-select">
                        <option value="task">Task</option>
                        <option value="story">Story</option>
                        <option value="bug">Bug</option>
                        <option value="epic">Epic</option>
                    </select>
                </div>
                <div>
                    <label class="fs-label" for="drawerPoints">Points</label>
                    <input id="drawerPoints" name="estimate_points" type="number" min="1" max="100" class="fs-input">
                </div>
            </div>

            <div>
                <label class="fs-label" for="drawerDue">Due Date</label>
                <input id="drawerDue" name="due_on" type="date" class="fs-input">
            </div>

            <div>
                <label class="fs-label" for="drawerDetails">Details</label>
                <textarea id="drawerDetails" name="details" rows="4" class="fs-textarea"></textarea>
            </div>

            <div style="margin-top:auto;padding-top:16px;border-top:1px solid #eceae2;display:flex;justify-content:space-between;gap:10px;">
                <button type="button" id="drawerDeleteBtn" class="fs-btn fs-btn-danger fs-btn-sm">Delete</button>
                <button type="submit" class="fs-btn fs-btn-primary fs-btn-sm">Save Changes</button>
            </div>
        </form>
    </aside>

    <script>
        window.__FLOWSPHERE_DASHBOARD__ = {
            snapshot: @json($snapshot),
            endpoints: {
                snapshot: @json(route('workspace.data.snapshot')),
                search: @json(route('workspace.data.search')),
                storeProject: @json(route('workspace.data.projects.store')),
                storeItem: @json(route('workspace.data.items.store')),
                updateItem: @json(url('/workspace/data/work-items')),
                notificationsReadAll: @json(route('workspace.data.notifications.readAll')),
                notificationsBase: @json(url('/workspace/data/notifications')),
            },
        };
    </script>
@endsection

@push('scripts')
    <script src="{{ asset('js/dashboard.js') }}"></script>
@endpush
