@extends('layouts.app')

@section('title', 'Board')

@section('content')
    {{-- board toolbar controls --}}
    <section class="fs-board-toolbar">
        <div class="fs-board-toolbar-left">
            <select id="boardProjectSelect" aria-label="Select project" style="min-width:190px;max-width:240px;"></select>

            <input id="boardSearch" type="text" class="fs-input fs-board-search" placeholder="Search cards (e.g. PHARMA-1)...">

            <select id="boardKindFilter" aria-label="Filter by type" style="min-width:136px;max-width:150px;">
                <option value="all">All Types</option>
                <option value="task">Task</option>
                <option value="story">Story</option>
                <option value="bug">Bug</option>
                <option value="epic">Epic</option>
            </select>

            <select id="boardUrgencyFilter" aria-label="Filter by priority" style="min-width:146px;max-width:162px;">
                <option value="all">All Priorities</option>
                <option value="highest">Highest</option>
                <option value="high">High</option>
                <option value="medium">Medium</option>
                <option value="low">Low</option>
                <option value="lowest">Lowest</option>
            </select>
        </div>

        <div class="fs-board-toolbar-right">
            <button type="button" id="openColumnsBtn" class="fs-btn fs-btn-ghost fs-btn-sm">
                ◫ Manage Columns
            </button>
            <button type="button" id="openBoardCreateBtn" class="fs-btn fs-btn-primary fs-btn-sm">
                + Create Item
            </button>
        </div>
    </section>

    {{-- horizontal drag and drop canvas --}}
    <section id="boardCanvas" class="fs-board-canvas" aria-label="Kanban board columns"></section>

    {{-- create work item modal --}}
    <div id="boardItemModal" class="fs-modal-backdrop" data-modal>
        <div class="fs-modal fs-modal-pad">
            <div class="fs-row-between" style="margin-bottom:14px;">
                <h3 style="margin:0;font-size:17px;font-weight:800;">Create Board Item</h3>
                <button type="button" class="fs-toast-close" style="color:#445663;font-size:22px;" data-close-modal="boardItemModal">×</button>
            </div>
            <div class="fs-ajax-alert" id="boardItemAlert"></div>

            <form id="boardCreateForm" novalidate>
                <div class="fs-form-grid-2">
                    <div class="fs-field">
                        <label class="fs-label" for="bItemKind">Type</label>
                        <select id="bItemKind" name="kind" class="fs-select">
                            <option value="task">Task</option>
                            <option value="story">Story</option>
                            <option value="bug">Bug</option>
                            <option value="epic">Epic</option>
                        </select>
                    </div>
                    <div class="fs-field">
                        <label class="fs-label" for="bItemStage">Column</label>
                        <select id="bItemStage" name="stage" class="fs-select"></select>
                    </div>
                </div>

                <div class="fs-field">
                    <label class="fs-label" for="bItemTitle">Title</label>
                    <input id="bItemTitle" name="title" type="text" class="fs-input" placeholder="Short clear summary..." required>
                    <span class="fs-error-text" data-err="title"></span>
                </div>

                <div class="fs-form-grid-2">
                    <div class="fs-field">
                        <label class="fs-label" for="bItemUrgency">Priority</label>
                        <select id="bItemUrgency" name="urgency" class="fs-select">
                            <option value="medium">Medium</option>
                            <option value="highest">Highest</option>
                            <option value="high">High</option>
                            <option value="low">Low</option>
                            <option value="lowest">Lowest</option>
                        </select>
                    </div>
                    <div class="fs-field">
                        <label class="fs-label" for="bItemPoints">Story Points</label>
                        <input id="bItemPoints" name="estimate_points" type="number" min="1" max="100" class="fs-input" placeholder="e.g. 3">
                    </div>
                </div>

                <div class="fs-field">
                    <label class="fs-label" for="bItemDue">Due Date</label>
                    <input id="bItemDue" name="due_on" type="date" class="fs-input">
                </div>

                <div class="fs-field">
                    <label class="fs-label" for="bItemDetails">Details</label>
                    <textarea id="bItemDetails" name="details" rows="3" class="fs-textarea" placeholder="Add context or acceptance criteria (optional)"></textarea>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:14px;">
                    <button type="button" class="fs-btn fs-btn-ghost fs-btn-sm" data-close-modal="boardItemModal">Cancel</button>
                    <button type="submit" class="fs-btn fs-btn-primary fs-btn-sm">Create Item →</button>
                </div>
            </form>
        </div>
    </div>

    {{-- manage custom columns modal --}}
    <div id="columnsModal" class="fs-modal-backdrop" data-modal>
        <div class="fs-modal fs-modal-pad">
            <div class="fs-row-between" style="margin-bottom:14px;">
                <h3 style="margin:0;font-size:17px;font-weight:800;">Manage Board Columns</h3>
                <button type="button" class="fs-toast-close" style="color:#445663;font-size:22px;" data-close-modal="columnsModal">×</button>
            </div>
            <div id="columnsList" class="fs-col-mgr-list"></div>

            <form id="addColumnForm" style="margin-top:16px;padding-top:14px;border-top:1px solid #eceae2;" novalidate>
                <div style="font-size:12px;font-weight:800;text-transform:uppercase;letter-spacing:0.06em;color:#516470;margin-bottom:10px;">Add New Column</div>
                <div class="fs-form-grid-2">
                    <div class="fs-field">
                        <label class="fs-label" for="newColName">Column Name</label>
                        <input id="newColName" name="name" type="text" class="fs-input" placeholder="e.g. QA Testing" required>
                    </div>
                    <div class="fs-field">
                        <label class="fs-label" for="newColWip">WIP Limit (optional)</label>
                        <input id="newColWip" name="wip_limit" type="number" min="1" max="500" class="fs-input" placeholder="e.g. 4">
                    </div>
                </div>
                <div class="fs-row-between" style="flex-wrap:wrap;gap:10px;">
                    <div style="flex:1;min-width:140px;">
                        <select id="newColColor" name="accent_color" class="fs-select">
                            <option value="#475569">Slate</option>
                            <option value="#1b4f72">Steel Blue</option>
                            <option value="#b45309">Amber</option>
                            <option value="#0f766e">Pine Teal</option>
                            <option value="#9f1239">Burgundy</option>
                        </select>
                    </div>
                    <label class="fs-check">
                        <input id="newColTerminal" type="checkbox" name="is_terminal" value="1">
                        Marks item as Done
                    </label>
                    <button type="submit" class="fs-btn fs-btn-primary fs-btn-sm">+ Add Column</button>
                </div>
            </form>
        </div>
    </div>

    {{-- slide over card detail drawer --}}
    <div id="boardDrawerBg" class="fs-drawer-backdrop"></div>
    <aside id="boardDrawer" class="fs-drawer" aria-label="Card details">
        <div class="fs-row-between" style="padding-bottom:14px;border-bottom:1px solid #eceae2;">
            <div>
                <span id="bdCode" class="fs-item-code">FS-1</span>
                <span id="bdProject" style="font-size:12px;color:#6c7d89;margin-left:8px;"></span>
            </div>
            <button type="button" id="closeBoardDrawer" class="fs-toast-close" style="color:#445663;font-size:22px;">×</button>
        </div>

        <form id="boardEditForm" style="display:flex;flex-direction:column;gap:12px;margin-top:16px;flex:1;" novalidate>
            <input type="hidden" id="bdId">

            <div>
                <label class="fs-label" for="bdTitle">Title</label>
                <input id="bdTitle" name="title" type="text" class="fs-input" required>
            </div>

            <div class="fs-form-grid-2">
                <div>
                    <label class="fs-label" for="bdStage">Column</label>
                    <select id="bdStage" name="stage" class="fs-select"></select>
                </div>
                <div>
                    <label class="fs-label" for="bdUrgency">Priority</label>
                    <select id="bdUrgency" name="urgency" class="fs-select">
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
                    <label class="fs-label" for="bdKind">Type</label>
                    <select id="bdKind" name="kind" class="fs-select">
                        <option value="task">Task</option>
                        <option value="story">Story</option>
                        <option value="bug">Bug</option>
                        <option value="epic">Epic</option>
                    </select>
                </div>
                <div>
                    <label class="fs-label" for="bdPoints">Points</label>
                    <input id="bdPoints" name="estimate_points" type="number" min="1" max="100" class="fs-input">
                </div>
            </div>

            <div>
                <label class="fs-label" for="bdDue">Due Date</label>
                <input id="bdDue" name="due_on" type="date" class="fs-input">
            </div>

            <div>
                <label class="fs-label" for="bdDetails">Details</label>
                <textarea id="bdDetails" name="details" rows="4" class="fs-textarea"></textarea>
            </div>

            <div style="margin-top:auto;padding-top:16px;border-top:1px solid #eceae2;display:flex;justify-content:space-between;gap:10px;">
                <button type="button" id="bdDeleteBtn" class="fs-btn fs-btn-danger fs-btn-sm">Delete</button>
                <button type="submit" class="fs-btn fs-btn-primary fs-btn-sm">Save Changes</button>
            </div>
        </form>
    </aside>

    <script>
        window.__FLOWSPHERE_BOARD__ = {
            payload: @json($boardPayload),
            endpoints: {
                data: @json(route('board.data.index')),
                move: @json(route('board.data.move')),
                stages: @json(url('/board/data/stages')),
                storeItem: @json(route('workspace.data.items.store')),
                itemsBase: @json(url('/workspace/data/work-items')),
                workspaceHome: @json(route('workspace.home')),
            },
        };
    </script>
@endsection

@push('scripts')
    <script src="{{ asset('js/board.js') }}"></script>
@endpush
