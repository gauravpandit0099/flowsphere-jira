/* dynamic dashboard controller script */
(function () {
    var config = window.__FLOWSPHERE_DASHBOARD__;
    if (!config) return;

    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    var state = {
        snapshot: config.snapshot,
        project_id: config.snapshot.active_project_id || '',
        stage: 'all',
        urgency: 'all',
        scope: 'all',
        q: '',
    };

    var stageLabels = {
        backlog: 'Backlog',
        todo: 'To Do',
        in_progress: 'In Progress',
        in_review: 'In Review',
        done: 'Done',
    };

    var stageColors = {
        done: '#0f766e',
        in_review: '#b45309',
        in_progress: '#1b4f72',
        todo: '#64748b',
        backlog: '#94a3b8',
    };

    /* escape html text safely */
    var esc = function (value) {
        return String(value === null || value === undefined ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };

    /* show centered floating toast */
    var showToast = function (type, message) {
        var wrap = document.getElementById('dynamicToastWrap');
        if (!wrap || !message) return;
        var toast = document.createElement('div');
        var cls = type === 'error' ? 'fs-toast-error' : (type === 'info' ? 'fs-toast-info' : 'fs-toast-success');
        var icon = type === 'error' ? '!' : (type === 'info' ? 'ℹ' : '✓');
        toast.className = 'fs-toast ' + cls;
        toast.innerHTML = '<span class="fs-toast-dot">' + icon + '</span><span></span><button type="button" class="fs-toast-close" aria-label="Close">×</button>';
        toast.querySelector('span:nth-child(2)').textContent = message;
        var close = function () {
            toast.classList.add('is-hiding');
            setTimeout(function () { toast.remove(); }, 250);
        };
        toast.querySelector('.fs-toast-close').addEventListener('click', close);
        wrap.appendChild(toast);
        setTimeout(close, 3600);
    };

    /* perform json fetch request */
    var requestJson = function (url, method, payload) {
        var opts = {
            method: method || 'GET',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        };
        if (payload !== undefined) {
            opts.headers['Content-Type'] = 'application/json';
            opts.body = JSON.stringify(payload);
        }
        return fetch(url, opts).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                return { ok: res.ok, status: res.status, data: data };
            });
        });
    };

    /* toggle button loading state */
    var setBtnLoading = function (btn, loading, text) {
        if (!btn) return;
        if (loading) {
            if (!btn.dataset.origHtml) btn.dataset.origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.classList.add('is-loading');
            btn.innerHTML = '<span class="fs-spinner"></span><span></span>';
            btn.querySelector('span:last-child').textContent = text || 'Saving...';
        } else {
            btn.disabled = false;
            btn.classList.remove('is-loading');
            if (btn.dataset.origHtml) btn.innerHTML = btn.dataset.origHtml;
        }
    };

    /* sync body scroll lock state */
    var syncScrollLock = function () {
        var anyModal = document.querySelector('.fs-modal-backdrop.is-open');
        var drawerOpen = document.getElementById('itemDrawer')?.classList.contains('is-open');
        document.body.classList.toggle('fs-scroll-locked', Boolean(anyModal || drawerOpen));
    };

    /* open or close dashboard modal */
    var toggleModal = function (id, open) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.toggle('is-open', open);
        syncScrollLock();
    };

    document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.fs-dropdown').forEach(function (d) { d.classList.remove('is-open'); });
            var target = btn.getAttribute('data-open-modal');
            if (target === 'itemModal' && (!state.snapshot.projects || state.snapshot.projects.length === 0)) {
                showToast('info', 'Create a project first to add work items.');
                toggleModal('projectModal', true);
                return;
            }
            toggleModal(target, true);
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            toggleModal(btn.getAttribute('data-close-modal'), false);
        });
    });

    document.querySelectorAll('[data-modal]').forEach(function (backdrop) {
        backdrop.addEventListener('click', function (e) {
            if (e.target === backdrop) {
                backdrop.classList.remove('is-open');
                syncScrollLock();
            }
        });
    });

    /* top nav dropdown toggles */
    document.querySelectorAll('[data-dropdown-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            var id = btn.getAttribute('data-dropdown-toggle');
            var menu = document.getElementById(id);
            document.querySelectorAll('.fs-dropdown').forEach(function (d) {
                if (d !== menu) d.classList.remove('is-open');
            });
            if (menu) menu.classList.toggle('is-open');
        });
    });

    document.addEventListener('click', function () {
        document.querySelectorAll('.fs-dropdown').forEach(function (d) { d.classList.remove('is-open'); });
    });

    document.querySelectorAll('.fs-dropdown').forEach(function (menu) {
        menu.addEventListener('click', function (e) { e.stopPropagation(); });
    });

    /* refresh snapshot from server */
    var refreshSnapshot = function () {
        var params = new URLSearchParams();
        if (state.project_id) params.set('project_id', state.project_id);
        if (state.stage && state.stage !== 'all') params.set('stage', state.stage);
        if (state.urgency && state.urgency !== 'all') params.set('urgency', state.urgency);
        if (state.scope && state.scope !== 'all') params.set('scope', state.scope);
        if (state.q) params.set('q', state.q);

        return requestJson(config.endpoints.snapshot + '?' + params.toString(), 'GET')
            .then(function (res) {
                if (!res.ok) return;
                state.snapshot = res.data.data;
                renderAll();
            });
    };

    /* render project dropdowns and cards */
    var renderProjects = function (projects) {
        var navList = document.getElementById('navProjectList');
        var strip = document.getElementById('projectsStrip');
        var filterSel = document.getElementById('projectFilterSelect');
        var modalSel = document.getElementById('itemProject');
        var quickSel = document.getElementById('quickProjectId');

        var optionsHtml = projects.map(function (p) {
            return '<option value="' + p.id + '">' + esc(p.code) + ' — ' + esc(p.title) + '</option>';
        }).join('');

        if (filterSel) {
            filterSel.innerHTML = '<option value="">All Projects</option>' + optionsHtml;
            filterSel.value = state.project_id ? String(state.project_id) : '';
            window.FsSelect?.sync(filterSel);
        }
        if (modalSel) {
            modalSel.innerHTML = optionsHtml;
            if (state.project_id) modalSel.value = String(state.project_id);
            window.FsSelect?.sync(modalSel);
        }
        if (quickSel) {
            quickSel.innerHTML = projects.length
                ? projects.map(function (p) { return '<option value="' + p.id + '">' + esc(p.code) + '</option>'; }).join('')
                : '<option value="">No project</option>';
            if (state.project_id) quickSel.value = String(state.project_id);
            window.FsSelect?.sync(quickSel);
        }

        if (navList) {
            navList.innerHTML = projects.length
                ? projects.map(function (p) {
                    var active = String(state.project_id) === String(p.id) ? ' is-selected' : '';
                    return '<button type="button" class="fs-dropdown-item' + active + '" data-select-project="' + p.id + '">' +
                        '<span class="fs-dot" style="background:' + esc(p.accent_color) + ';"></span>' +
                        '<span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + esc(p.title) + '</span>' +
                        '<small style="color:#6c7d89;">' + esc(p.code) + '</small></button>';
                }).join('')
                : '<div style="padding:10px 12px;font-size:12px;color:#6c7d89;">No projects yet.</div>';

            navList.querySelectorAll('[data-select-project]').forEach(function (el) {
                el.addEventListener('click', function () {
                    state.project_id = el.getAttribute('data-select-project') || '';
                    document.getElementById('projectsMenu')?.classList.remove('is-open');
                    refreshSnapshot();
                });
            });
        }

        if (!strip) return;
        if (!projects.length) {
            strip.innerHTML = '<div class="fs-empty-card">' +
                '<div><strong>No projects created yet</strong><p>Create your first project to start tracking epics, issues, and progress right here on the dashboard.</p></div>' +
                '<button type="button" class="fs-btn fs-btn-primary fs-btn-sm" id="emptyCreateProj">+ Create First Project</button>' +
                '</div>';
            document.getElementById('emptyCreateProj')?.addEventListener('click', function () {
                toggleModal('projectModal', true);
            });
            return;
        }

        strip.innerHTML = projects.slice(0, 6).map(function (p) {
            var isSelected = String(state.project_id) === String(p.id);
            return '<button type="button" class="fs-project-card' + (isSelected ? ' is-selected' : '') + '" data-pick-project="' + p.id + '" style="border-top-color:' + esc(p.accent_color) + ';">' +
                '<div class="fs-row-between">' +
                '<span class="fs-project-code">' + esc(p.code) + '</span>' +
                '<span class="fs-pill fs-pill-slate">' + esc(p.board_style) + '</span></div>' +
                '<div class="fs-project-title">' + esc(p.title) + '</div>' +
                '<div class="fs-mini-bar"><div style="width:' + p.progress + '%;background:' + esc(p.accent_color) + ';"></div></div>' +
                '<div class="fs-row-between" style="font-size:11.5px;color:#6c7d89;">' +
                '<span>' + p.open_items + ' open • ' + p.done_items + ' done</span>' +
                '<a href="/board?project=' + p.id + '" class="fs-link" data-open-board style="font-size:11.5px;">Board →</a></div>' +
                '</button>';
        }).join('');

        strip.querySelectorAll('[data-open-board]').forEach(function (link) {
            link.addEventListener('click', function (ev) { ev.stopPropagation(); });
        });

        strip.querySelectorAll('[data-pick-project]').forEach(function (card) {
            card.addEventListener('click', function () {
                var picked = card.getAttribute('data-pick-project');
                state.project_id = String(state.project_id) === String(picked) ? '' : picked;
                refreshSnapshot();
            });
        });
    };

    /* render kpi metrics and hero */
    var renderKpis = function (kpis) {
        var el = function (id) { return document.getElementById(id); };
        if (el('kpiOpen')) el('kpiOpen').textContent = kpis.open;
        if (el('kpiInProgress')) el('kpiInProgress').textContent = kpis.in_progress;
        if (el('kpiDueSoon')) el('kpiDueSoon').textContent = kpis.due_soon;
        if (el('kpiCompleted')) el('kpiCompleted').textContent = kpis.completed;
        if (el('kpiTotalNote')) el('kpiTotalNote').textContent = kpis.total + ' total items';
        if (el('kpiDueTodayNote')) el('kpiDueTodayNote').textContent = kpis.due_today + ' due today';
        if (el('kpiRateNote')) el('kpiRateNote').textContent = kpis.completion_rate + '% completion';
        if (el('heroSummary')) {
            el('heroSummary').textContent = kpis.open + ' open • ' + kpis.due_today + ' due today • ' + kpis.completed + ' completed (' + kpis.completion_rate + '%)';
        }
    };

    /* render stage pill counters */
    var renderStageTabs = function (counts) {
        document.querySelectorAll('#stageTabs [data-count]').forEach(function (span) {
            var key = span.getAttribute('data-count');
            span.textContent = counts[key] || 0;
        });
        document.querySelectorAll('#stageTabs .fs-stage-pill').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-stage') === state.stage);
        });
    };

    /* render interactive work queue list */
    var renderQueue = function (items) {
        var list = document.getElementById('queueList');
        if (!list) return;

        if (!items.length) {
            list.innerHTML = '<div class="fs-empty-inline">No work items match your current filter. Add one below or click <strong>+ Create</strong>.</div>';
            return;
        }

        list.innerHTML = items.map(function (item) {
            var dueHtml = item.due_label
                ? '<span class="fs-due' + (item.is_overdue ? ' is-overdue' : '') + '">' + esc(item.due_label) + '</span>'
                : '<span class="fs-due is-empty">No date</span>';

            var options = Object.keys(stageLabels).map(function (k) {
                return '<option value="' + k + '"' + (item.stage === k ? ' selected' : '') + '>' + stageLabels[k] + '</option>';
            }).join('');

            return '<div class="fs-queue-row" data-item-row="' + item.id + '">' +
                '<div class="fs-queue-main" data-open-item="' + item.id + '">' +
                '<span class="fs-kind-dot is-' + esc(item.kind) + '" title="' + esc(item.kind) + '"></span>' +
                '<span class="fs-item-code">' + esc(item.item_code) + '</span>' +
                '<span class="fs-queue-title">' + esc(item.title) + '</span>' +
                '</div>' +
                '<div class="fs-queue-meta">' +
                '<span class="fs-urgency is-' + esc(item.urgency) + '">' + esc(item.urgency) + '</span>' +
                dueHtml +
                '<select class="fs-stage-select" data-stage-select="' + item.id + '" aria-label="Change stage">' + options + '</select>' +
                '</div></div>';
        }).join('');

        list.querySelectorAll('[data-open-item]').forEach(function (el) {
            el.addEventListener('click', function () {
                var id = Number(el.getAttribute('data-open-item'));
                var found = (state.snapshot.queue_items || []).find(function (i) { return i.id === id; });
                if (found) openDrawer(found);
            });
        });

        list.querySelectorAll('[data-stage-select]').forEach(function (sel) {
            window.FsSelect?.enhance(sel);
            sel.addEventListener('change', function () {
                var id = Number(sel.getAttribute('data-stage-select'));
                var stage = sel.value;
                sel.disabled = true;
                requestJson(config.endpoints.updateItem + '/' + id + '/stage', 'PATCH', { stage: stage })
                    .then(function (res) {
                        if (res.ok) {
                            showToast('success', res.data.message || 'Stage updated.');
                            refreshSnapshot();
                        } else {
                            showToast('error', res.data.message || 'Could not update stage.');
                            sel.disabled = false;
                        }
                    })
                    .catch(function () {
                        showToast('error', 'Network error updating stage.');
                        sel.disabled = false;
                    });
            });
        });
    };

    /* render svg donut chart */
    var renderDonut = function (counts, rate) {
        var svg = document.getElementById('stageDonut');
        var legend = document.getElementById('donutLegend');
        var rateEl = document.getElementById('donutRate');
        if (rateEl) rateEl.textContent = rate + '%';
        if (!svg || !legend) return;

        var total = counts.all || 0;
        var radius = 46;
        var circ = 2 * Math.PI * radius;
        var keys = ['done', 'in_review', 'in_progress', 'todo', 'backlog'];

        if (total === 0) {
            svg.innerHTML = '<circle cx="60" cy="60" r="46" fill="none" stroke="#e3e0d6" stroke-width="12" />';
        } else {
            var offset = 0;
            svg.innerHTML = keys.map(function (k) {
                var val = counts[k] || 0;
                if (!val) return '';
                var seg = (val / total) * circ;
                var markup = '<circle cx="60" cy="60" r="46" fill="none" stroke="' + stageColors[k] + '" stroke-width="12" stroke-dasharray="' + seg.toFixed(2) + ' ' + circ.toFixed(2) + '" stroke-dashoffset="' + (-offset).toFixed(2) + '" transform="rotate(-90 60 60)" />';
                offset += seg;
                return markup;
            }).join('');
        }

        legend.innerHTML = keys.map(function (k) {
            return '<div class="fs-legend-row"><span><i style="background:' + stageColors[k] + ';"></i>' + stageLabels[k] + '</span><strong>' + (counts[k] || 0) + '</strong></div>';
        }).join('');
    };

    /* render seven day trend bars */
    var renderTrend = function (trend) {
        var wrap = document.getElementById('trendChart');
        var badge = document.getElementById('trendTotalBadge');
        if (!wrap) return;

        var sum = trend.reduce(function (acc, d) { return acc + d.count; }, 0);
        if (badge) badge.textContent = sum + ' done';

        var max = Math.max.apply(null, trend.map(function (d) { return d.count; }).concat([1]));
        wrap.innerHTML = trend.map(function (d) {
            var pct = d.count === 0 ? 6 : Math.max(16, Math.round((d.count / max) * 100));
            return '<div class="fs-trend-col" title="' + esc(d.date) + ': ' + d.count + ' completed">' +
                '<div class="fs-trend-val">' + d.count + '</div>' +
                '<div class="fs-trend-track"><div class="fs-trend-bar' + (d.count > 0 ? ' has-data' : '') + '" style="height:' + pct + '%;"></div></div>' +
                '<span class="fs-trend-lbl">' + esc(d.label) + '</span></div>';
        }).join('');
    };

    /* render upcoming deadlines card */
    var renderUpcoming = function (items) {
        var wrap = document.getElementById('upcomingList');
        if (!wrap) return;
        if (!items.length) {
            wrap.innerHTML = '<p style="margin:0;font-size:12.5px;color:#6c7d89;">No upcoming due dates right now.</p>';
            return;
        }
        wrap.innerHTML = items.map(function (item) {
            return '<button type="button" class="fs-upcoming-row" data-upcoming-id="' + item.id + '">' +
                '<div style="min-width:0;text-align:left;"><span class="fs-item-code">' + esc(item.item_code) + '</span>' +
                '<div class="fs-upcoming-title">' + esc(item.title) + '</div></div>' +
                '<span class="fs-due' + (item.is_overdue ? ' is-overdue' : '') + '">' + esc(item.due_label) + '</span></button>';
        }).join('');

        wrap.querySelectorAll('[data-upcoming-id]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = Number(btn.getAttribute('data-upcoming-id'));
                var found = items.find(function (i) { return i.id === id; });
                if (found) openDrawer(found);
            });
        });
    };

    /* render notification bell dropdown */
    var renderNotifications = function (notifications, unreadCount) {
        var badge = document.getElementById('notifBadge');
        var list = document.getElementById('notifList');
        if (badge) {
            badge.style.display = unreadCount > 0 ? 'inline-flex' : 'none';
            badge.textContent = unreadCount > 9 ? '9+' : String(unreadCount);
        }
        if (!list) return;
        if (!notifications.length) {
            list.innerHTML = '<div style="padding:16px 12px;text-align:center;font-size:12px;color:#6c7d89;">You are all caught up!</div>';
            return;
        }
        list.innerHTML = notifications.map(function (n) {
            return '<button type="button" class="fs-notif-row' + (n.is_read ? '' : ' is-unread') + '" data-notif-id="' + n.id + '">' +
                '<span class="fs-notif-dot"></span>' +
                '<div style="min-width:0;text-align:left;flex:1;">' +
                '<strong>' + esc(n.title) + '</strong>' +
                (n.message ? '<div>' + esc(n.message) + '</div>' : '') +
                '<small>' + esc(n.time_ago || '') + '</small></div></button>';
        }).join('');

        list.querySelectorAll('[data-notif-id]').forEach(function (row) {
            row.addEventListener('click', function () {
                var id = row.getAttribute('data-notif-id');
                requestJson(config.endpoints.notificationsBase + '/' + id + '/read', 'PATCH')
                    .then(function () { refreshSnapshot(); });
            });
        });
    };

    /* render full dashboard state */
    var renderAll = function () {
        var snap = state.snapshot;
        renderProjects(snap.projects || []);
        renderKpis(snap.kpis || {});
        renderStageTabs(snap.stage_counts || {});
        renderQueue(snap.queue_items || []);
        renderDonut(snap.stage_counts || {}, snap.kpis?.completion_rate || 0);
        renderTrend(snap.trend || []);
        renderUpcoming(snap.upcoming_items || []);
        renderNotifications(snap.notifications || [], snap.unread_count || 0);
    };

    /* drawer open and close helpers */
    var drawer = document.getElementById('itemDrawer');
    var drawerBg = document.getElementById('drawerBackdrop');

    var openDrawer = function (item) {
        document.getElementById('drawerItemId').value = item.id;
        document.getElementById('drawerCode').textContent = item.item_code;
        document.getElementById('drawerProject').textContent = item.project_title || '';
        document.getElementById('drawerTitle').value = item.title || '';
        document.getElementById('drawerStage').value = item.stage || 'todo';
        document.getElementById('drawerUrgency').value = item.urgency || 'medium';
        document.getElementById('drawerKind').value = item.kind || 'task';
        document.getElementById('drawerPoints').value = item.estimate_points || '';
        document.getElementById('drawerDue').value = item.due_on || '';
        window.FsDate?.sync(document.getElementById('drawerDue'));
        document.getElementById('drawerDetails').value = item.details || '';
        ['drawerStage', 'drawerUrgency', 'drawerKind'].forEach(function (id) {
            window.FsSelect?.sync(document.getElementById(id));
        });
        drawer?.classList.add('is-open');
        drawerBg?.classList.add('is-open');
        syncScrollLock();
    };

    var closeDrawer = function () {
        drawer?.classList.remove('is-open');
        drawerBg?.classList.remove('is-open');
        syncScrollLock();
    };

    document.getElementById('closeDrawerBtn')?.addEventListener('click', closeDrawer);
    drawerBg?.addEventListener('click', closeDrawer);

    /* wire top nav project filter */
    document.getElementById('projectFilterSelect')?.addEventListener('change', function (e) {
        state.project_id = e.target.value;
        refreshSnapshot();
    });

    document.querySelector('[data-select-project=""]')?.addEventListener('click', function () {
        state.project_id = '';
        document.getElementById('projectsMenu')?.classList.remove('is-open');
        refreshSnapshot();
    });

    /* wire kpi card quick filters */
    document.querySelectorAll('[data-kpi-stage]').forEach(function (card) {
        card.addEventListener('click', function () {
            var target = card.getAttribute('data-kpi-stage');
            if (target === 'due_soon') {
                state.stage = 'all';
            } else {
                state.stage = target;
            }
            refreshSnapshot();
            document.getElementById('workQueueSection')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    /* wire stage and scope tabs */
    document.querySelectorAll('#stageTabs .fs-stage-pill').forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.stage = btn.getAttribute('data-stage');
            refreshSnapshot();
        });
    });

    document.querySelectorAll('#scopeTabs .fs-seg-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            state.scope = btn.getAttribute('data-scope');
            document.querySelectorAll('#scopeTabs .fs-seg-btn').forEach(function (b) {
                b.classList.toggle('is-active', b === btn);
            });
            refreshSnapshot();
        });
    });

    document.getElementById('urgencyFilter')?.addEventListener('change', function (e) {
        state.urgency = e.target.value;
        refreshSnapshot();
    });

    var searchTimer = null;
    document.getElementById('queueSearch')?.addEventListener('input', function (e) {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            state.q = e.target.value.trim();
            refreshSnapshot();
        }, 220);
    });

    /* mark all notifications read */
    document.getElementById('markAllReadBtn')?.addEventListener('click', function () {
        requestJson(config.endpoints.notificationsReadAll, 'POST').then(function (res) {
            if (res.ok) {
                showToast('info', 'All notifications marked as read.');
                refreshSnapshot();
            }
        });
    });

    /* clear modal errors while typing */
    ['createProjectForm', 'createItemForm'].forEach(function (formId) {
        var f = document.getElementById(formId);
        if (!f) return;
        f.querySelectorAll('input, textarea, select').forEach(function (field) {
            var clearField = function () {
                var err = f.querySelector('[data-err="' + field.name + '"]');
                if (err) err.textContent = '';
            };
            field.addEventListener('input', clearField);
            field.addEventListener('change', clearField);
        });
    });

    /* create project ajax submit */
    document.getElementById('createProjectForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        var form = e.target;
        var btn = form.querySelector('button[type="submit"]');
        form.querySelectorAll('[data-err]').forEach(function (el) { el.textContent = ''; });
        document.getElementById('projectModalAlert').innerHTML = '';

        var payload = {
            title: form.title.value.trim(),
            code: form.code.value.trim().toUpperCase(),
            board_style: form.board_style.value,
            accent_color: form.accent_color.value,
            description: form.description.value.trim(),
        };

        setBtnLoading(btn, true, 'Creating...');
        requestJson(config.endpoints.storeProject, 'POST', payload)
            .then(function (res) {
                setBtnLoading(btn, false);
                if (res.ok) {
                    form.reset();
                    form.querySelectorAll('select').forEach(function (s) { window.FsSelect?.sync(s); });
                    toggleModal('projectModal', false);
                    state.project_id = res.data.data.id;
                    showToast('success', res.data.message || 'Project created.');
                    refreshSnapshot();
                } else {
                    var errs = res.data.errors || {};
                    Object.keys(errs).forEach(function (k) {
                        var el = form.querySelector('[data-err="' + k + '"]');
                        if (el) el.textContent = errs[k][0];
                    });
                    document.getElementById('projectModalAlert').innerHTML = '<div class="fs-alert fs-alert-error">' + esc(res.data.message || 'Please check fields.') + '</div>';
                }
            })
            .catch(function () {
                setBtnLoading(btn, false);
                showToast('error', 'Network error creating project.');
            });
    });

    /* create work item ajax submit */
    document.getElementById('createItemForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        var form = e.target;
        var btn = form.querySelector('button[type="submit"]');
        form.querySelectorAll('[data-err]').forEach(function (el) { el.textContent = ''; });
        document.getElementById('itemModalAlert').innerHTML = '';

        var payload = {
            project_id: form.project_id.value,
            kind: form.kind.value,
            title: form.title.value.trim(),
            stage: form.stage.value,
            urgency: form.urgency.value,
            due_on: form.due_on.value || null,
            estimate_points: form.estimate_points.value ? Number(form.estimate_points.value) : null,
            details: form.details.value.trim(),
        };

        setBtnLoading(btn, true, 'Creating...');
        requestJson(config.endpoints.storeItem, 'POST', payload)
            .then(function (res) {
                setBtnLoading(btn, false);
                if (res.ok) {
                    form.reset();
                    form.querySelectorAll('select').forEach(function (s) { window.FsSelect?.sync(s); });
                    form.querySelectorAll('input[type="date"]').forEach(function (d) { window.FsDate?.sync(d); });
                    toggleModal('itemModal', false);
                    showToast('success', res.data.message || 'Work item created.');
                    refreshSnapshot();
                } else {
                    var errs = res.data.errors || {};
                    Object.keys(errs).forEach(function (k) {
                        var el = form.querySelector('[data-err="' + k + '"]');
                        if (el) el.textContent = errs[k][0];
                    });
                    document.getElementById('itemModalAlert').innerHTML = '<div class="fs-alert fs-alert-error">' + esc(res.data.message || 'Please check fields.') + '</div>';
                }
            })
            .catch(function () {
                setBtnLoading(btn, false);
                showToast('error', 'Network error creating item.');
            });
    });

    /* inline quick add form submit */
    document.getElementById('quickAddForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        var projId = document.getElementById('quickProjectId').value;
        var titleInput = document.getElementById('quickTitle');
        var title = titleInput.value.trim();
        if (!projId) {
            showToast('info', 'Create a project first.');
            toggleModal('projectModal', true);
            return;
        }
        if (title.length < 2) {
            showToast('error', 'Please enter a short task title.');
            titleInput.focus();
            return;
        }
        var btn = e.target.querySelector('button[type="submit"]');
        setBtnLoading(btn, true, '...');
        requestJson(config.endpoints.storeItem, 'POST', {
            project_id: Number(projId),
            title: title,
            urgency: document.getElementById('quickUrgency').value,
            stage: state.stage !== 'all' ? state.stage : 'todo',
        })
            .then(function (res) {
                setBtnLoading(btn, false);
                if (res.ok) {
                    titleInput.value = '';
                    showToast('success', res.data.message || 'Item added.');
                    refreshSnapshot();
                } else {
                    showToast('error', res.data.message || 'Could not add item.');
                }
            })
            .catch(function () {
                setBtnLoading(btn, false);
                showToast('error', 'Network error adding item.');
            });
    });

    /* save changes from detail drawer */
    document.getElementById('drawerEditForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        var id = document.getElementById('drawerItemId').value;
        var btn = e.target.querySelector('button[type="submit"]');
        var payload = {
            title: document.getElementById('drawerTitle').value.trim(),
            stage: document.getElementById('drawerStage').value,
            urgency: document.getElementById('drawerUrgency').value,
            kind: document.getElementById('drawerKind').value,
            estimate_points: document.getElementById('drawerPoints').value ? Number(document.getElementById('drawerPoints').value) : null,
            due_on: document.getElementById('drawerDue').value || null,
            details: document.getElementById('drawerDetails').value.trim(),
        };

        setBtnLoading(btn, true, 'Saving...');
        requestJson(config.endpoints.updateItem + '/' + id, 'PUT', payload)
            .then(function (res) {
                setBtnLoading(btn, false);
                if (res.ok) {
                    closeDrawer();
                    showToast('success', res.data.message || 'Changes saved.');
                    refreshSnapshot();
                } else {
                    showToast('error', res.data.message || 'Could not save changes.');
                }
            })
            .catch(function () {
                setBtnLoading(btn, false);
                showToast('error', 'Network error saving changes.');
            });
    });

    /* delete item from detail drawer */
    document.getElementById('drawerDeleteBtn')?.addEventListener('click', function () {
        var id = document.getElementById('drawerItemId').value;
        if (!window.confirm('Delete this work item?')) return;
        requestJson(config.endpoints.updateItem + '/' + id, 'DELETE').then(function (res) {
            if (res.ok) {
                closeDrawer();
                showToast('info', 'Work item deleted.');
                refreshSnapshot();
            } else {
                showToast('error', res.data.message || 'Delete failed.');
            }
        });
    });

    /* live command palette ajax search */
    var cmdInput = document.getElementById('cmdInput');
    var cmdResults = document.getElementById('cmdResults');
    var cmdTimer = null;
    if (cmdInput && cmdResults) {
        cmdInput.addEventListener('input', function () {
            clearTimeout(cmdTimer);
            cmdTimer = setTimeout(function () {
                requestJson(config.endpoints.search + '?q=' + encodeURIComponent(cmdInput.value.trim()), 'GET')
                    .then(function (res) {
                        if (!res.ok) return;
                        var projects = res.data.data.projects || [];
                        var items = res.data.data.items || [];
                        var html = '';
                        projects.forEach(function (p) {
                            html += '<button type="button" class="fs-dropdown-item" data-cmd-proj="' + p.id + '"><span class="fs-dot" style="background:' + esc(p.accent_color) + ';"></span> ' + esc(p.code) + ' — ' + esc(p.title) + '</button>';
                        });
                        items.forEach(function (it) {
                            html += '<button type="button" class="fs-dropdown-item" data-cmd-item="' + it.id + '"><span class="fs-item-code">' + esc(it.item_code) + '</span> ' + esc(it.title) + '</button>';
                        });
                        cmdResults.innerHTML = html || '<div style="padding:14px;text-align:center;font-size:12px;color:#6c7d89;">No matches found.</div>';

                        cmdResults.querySelectorAll('[data-cmd-proj]').forEach(function (b) {
                            b.addEventListener('click', function () {
                                state.project_id = b.getAttribute('data-cmd-proj');
                                document.getElementById('cmdModal')?.classList.remove('is-open');
                                refreshSnapshot();
                            });
                        });
                        cmdResults.querySelectorAll('[data-cmd-item]').forEach(function (b) {
                            b.addEventListener('click', function () {
                                var id = Number(b.getAttribute('data-cmd-item'));
                                var found = items.find(function (i) { return i.id === id; });
                                document.getElementById('cmdModal')?.classList.remove('is-open');
                                if (found) openDrawer(found);
                            });
                        });
                    });
            }, 200);
        });
    }

    renderAll();
})();
