/* interactive drag and drop board controller */
(function () {
    var config = window.__FLOWSPHERE_BOARD__;
    if (!config) return;

    var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    var state = {
        payload: config.payload,
        project_id: config.payload.active_project ? config.payload.active_project.id : '',
        kind: 'all',
        urgency: 'all',
        q: '',
    };
    var draggingCard = null;
    var draggingItemId = null;
    var dropIndicator = document.createElement('div');
    dropIndicator.className = 'fs-drop-indicator';

    /* remove drag indicator safely */
    var clearDropIndicator = function () {
        dropIndicator.remove();
        document.querySelectorAll('.fs-bcol').forEach(function (c) { c.classList.remove('is-drop-over'); });
    };

    /* escape html safely */
    var esc = function (val) {
        return String(val === null || val === undefined ? '' : val)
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
        toast.innerHTML = '<span class="fs-toast-dot">' + icon + '</span><span></span><button type="button" class="fs-toast-close">×</button>';
        toast.querySelector('span:nth-child(2)').textContent = message;
        var dismiss = function () {
            toast.classList.add('is-hiding');
            setTimeout(function () { toast.remove(); }, 250);
        };
        toast.querySelector('.fs-toast-close').addEventListener('click', dismiss);
        wrap.appendChild(toast);
        setTimeout(dismiss, 3400);
    };

    /* perform json fetch helper */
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

    /* lock body scroll for overlays */
    var syncScrollLock = function () {
        var anyModal = document.querySelector('.fs-modal-backdrop.is-open');
        var drawerOpen = document.getElementById('boardDrawer')?.classList.contains('is-open');
        document.body.classList.toggle('fs-scroll-locked', Boolean(anyModal || drawerOpen));
    };

    var toggleModal = function (id, open) {
        var el = document.getElementById(id);
        if (!el) return;
        el.classList.toggle('is-open', open);
        syncScrollLock();
    };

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

    /* reload board data from server */
    var reloadBoard = function () {
        var params = new URLSearchParams();
        if (state.project_id) params.set('project_id', state.project_id);
        if (state.kind !== 'all') params.set('kind', state.kind);
        if (state.urgency !== 'all') params.set('urgency', state.urgency);
        if (state.q) params.set('q', state.q);

        return requestJson(config.endpoints.data + '?' + params.toString(), 'GET')
            .then(function (res) {
                if (!res.ok) return;
                state.payload = res.data.data;
                state.project_id = state.payload.active_project ? state.payload.active_project.id : '';
                renderAll();
            });
    };

    /* populate project and stage selects */
    var syncSelectors = function () {
        var projects = state.payload.projects || [];
        var stages = state.payload.stages || [];
        var pSel = document.getElementById('boardProjectSelect');
        if (pSel) {
            pSel.innerHTML = projects.length
                ? projects.map(function (p) { return '<option value="' + p.id + '">' + esc(p.code) + ' — ' + esc(p.title) + '</option>'; }).join('')
                : '<option value="">No projects</option>';
            pSel.value = state.project_id ? String(state.project_id) : '';
            window.FsSelect?.sync(pSel);
        }

        ['bItemStage', 'bdStage'].forEach(function (id) {
            var sel = document.getElementById(id);
            if (!sel) return;
            sel.innerHTML = stages.map(function (s) {
                return '<option value="' + esc(s.slug) + '">' + esc(s.name) + '</option>';
            }).join('');
            window.FsSelect?.sync(sel);
        });
    };

    /* build single draggable card element */
    var buildCard = function (item) {
        var card = document.createElement('article');
        card.className = 'fs-bcard';
        card.setAttribute('draggable', 'true');
        card.dataset.itemId = String(item.id);

        var dueHtml = item.due_label
            ? '<span class="fs-due' + (item.is_overdue ? ' is-overdue' : '') + '">' + esc(item.due_label) + '</span>'
            : '';
        var ptsHtml = item.estimate_points
            ? '<span class="fs-pts-chip">' + esc(item.estimate_points) + ' pts</span>'
            : '';

        card.innerHTML =
            '<div class="fs-bcard-top">' +
            '<span class="fs-bcard-key"><i class="fs-kind-dot is-' + esc(item.kind) + '"></i>' + esc(item.item_code) + '</span>' +
            '<span class="fs-urgency is-' + esc(item.urgency) + '">' + esc(item.urgency) + '</span>' +
            '</div>' +
            '<div class="fs-bcard-title">' + esc(item.title) + '</div>' +
            '<div class="fs-bcard-foot">' +
            '<span class="fs-bcard-kind">' + esc(item.kind) + '</span>' +
            '<div style="display:flex;align-items:center;gap:6px;">' + dueHtml + ptsHtml + '</div>' +
            '</div>';

        card.addEventListener('click', function () {
            if (card.classList.contains('is-dragging')) return;
            openDrawer(item);
        });

        card.addEventListener('dragstart', function (ev) {
            draggingCard = card;
            draggingItemId = item.id;
            ev.dataTransfer.effectAllowed = 'move';
            ev.dataTransfer.setData('text/plain', String(item.id));
            document.body.classList.add('fs-is-dragging');
            requestAnimationFrame(function () { card.classList.add('is-dragging'); });
        });

        card.addEventListener('dragend', function () {
            card.classList.remove('is-dragging');
            document.body.classList.remove('fs-is-dragging');
            clearDropIndicator();
            draggingCard = null;
            draggingItemId = null;
        });

        return card;
    };

    /* find card directly after cursor */
    var getDragAfterElement = function (container, y) {
        var cards = Array.prototype.slice.call(container.querySelectorAll('.fs-bcard:not(.is-dragging)'));
        return cards.reduce(function (closest, child) {
            var box = child.getBoundingClientRect();
            var offset = y - box.top - box.height / 2;
            if (offset < 0 && offset > closest.offset) {
                return { offset: offset, element: child };
            }
            return closest;
        }, { offset: Number.NEGATIVE_INFINITY, element: null }).element;
    };

    /* update column counts and wip badges */
    var refreshColumnCounts = function () {
        document.querySelectorAll('.fs-bcol').forEach(function (col) {
            var body = col.querySelector('.fs-bcol-body');
            var count = body ? body.querySelectorAll('.fs-bcard').length : 0;
            var wip = Number(col.dataset.wip || 0);
            var countEl = col.querySelector('.fs-bcol-count');
            if (countEl) countEl.textContent = wip > 0 ? count + '/' + wip : String(count);
            col.classList.toggle('is-wip-over', wip > 0 && count > wip);

            var empty = body?.querySelector('.fs-bcol-empty');
            if (empty) empty.style.display = count === 0 ? 'flex' : 'none';
        });
    };

    /* render horizontal drag drop board */
    var renderBoard = function () {
        var canvas = document.getElementById('boardCanvas');
        if (!canvas) return;
        canvas.innerHTML = '';

        var active = state.payload.active_project;
        if (!active) {
            canvas.innerHTML = '<div class="fs-empty-card">' +
                '<div><strong>No project available yet</strong><p>Create a project from your Dashboard first to unlock its drag-and-drop board.</p></div>' +
                '<a href="' + esc(config.endpoints.workspaceHome) + '" class="fs-btn fs-btn-primary fs-btn-sm">Go to Dashboard →</a>' +
                '</div>';
            return;
        }

        var stages = state.payload.stages || [];
        var items = state.payload.items || [];
        var knownSlugs = stages.map(function (s) { return s.slug; });

        stages.forEach(function (stage, index) {
            var col = document.createElement('div');
            col.className = 'fs-bcol';
            col.dataset.slug = stage.slug;
            col.dataset.wip = stage.wip_limit ? String(stage.wip_limit) : '';

            var colItems = items.filter(function (it) {
                if (it.stage === stage.slug) return true;
                /* show orphan items in first column */
                return index === 0 && knownSlugs.indexOf(it.stage) === -1;
            });

            col.innerHTML =
                '<div class="fs-bcol-bar" style="background:' + esc(stage.accent_color) + ';"></div>' +
                '<div class="fs-bcol-head">' +
                '<span class="fs-bcol-title">' + esc(stage.name) + (stage.is_terminal ? ' ✓' : '') + '</span>' +
                '<span class="fs-bcol-count"></span>' +
                '</div>' +
                '<div class="fs-bcol-body"><div class="fs-bcol-empty">Drop a card here</div></div>' +
                '<button type="button" class="fs-bcol-add" data-add-stage="' + esc(stage.slug) + '">+ Add card</button>';

            var body = col.querySelector('.fs-bcol-body');
            colItems.forEach(function (it) {
                body.appendChild(buildCard(it));
            });

            /* column drag and drop handlers */
            col.addEventListener('dragover', function (ev) {
                ev.preventDefault();
                ev.dataTransfer.dropEffect = 'move';
                if (!draggingCard) return;

                document.querySelectorAll('.fs-bcol').forEach(function (c) {
                    if (c !== col) c.classList.remove('is-drop-over');
                });
                col.classList.add('is-drop-over');

                var after = getDragAfterElement(body, ev.clientY);
                if (after === null) {
                    if (body.lastElementChild !== dropIndicator) body.appendChild(dropIndicator);
                } else if (after.previousElementSibling !== dropIndicator) {
                    body.insertBefore(dropIndicator, after);
                }
            });

            col.addEventListener('dragleave', function (ev) {
                if (!col.contains(ev.relatedTarget)) {
                    col.classList.remove('is-drop-over');
                }
            });

            col.addEventListener('drop', function (ev) {
                ev.preventDefault();
                if (!draggingCard || !draggingItemId) {
                    clearDropIndicator();
                    return;
                }

                /* place card once at indicator */
                if (dropIndicator.parentNode === body) {
                    body.insertBefore(draggingCard, dropIndicator);
                } else {
                    body.appendChild(draggingCard);
                }

                clearDropIndicator();
                draggingCard.classList.remove('is-dragging');
                document.body.classList.remove('fs-is-dragging');

                var orderedIds = Array.prototype.slice.call(body.querySelectorAll('.fs-bcard')).map(function (c) {
                    return Number(c.dataset.itemId);
                });

                refreshColumnCounts();

                requestJson(config.endpoints.move, 'PATCH', {
                    item_id: Number(draggingItemId),
                    target_stage: stage.slug,
                    ordered_ids: orderedIds,
                })
                    .then(function (res) {
                        if (res.ok) {
                            showToast('success', res.data.message || 'Card moved.');
                            reloadBoard();
                        } else {
                            showToast('error', res.data.message || 'Move failed.');
                            reloadBoard();
                        }
                    })
                    .catch(function () {
                        showToast('error', 'Network error moving card.');
                        reloadBoard();
                    });
            });

            col.querySelector('[data-add-stage]').addEventListener('click', function () {
                if (!state.payload.active_project) return;
                document.getElementById('bItemStage').value = stage.slug;
                window.FsSelect?.sync(document.getElementById('bItemStage'));
                toggleModal('boardItemModal', true);
            });

            canvas.appendChild(col);
        });

        refreshColumnCounts();
    };

    /* render column manager modal rows */
    var renderColumnManager = function () {
        var list = document.getElementById('columnsList');
        if (!list) return;
        var stages = state.payload.stages || [];

        list.innerHTML = stages.map(function (s) {
            return '<div class="fs-col-mgr-row" data-stage-row="' + s.id + '">' +
                '<span class="fs-dot" style="background:' + esc(s.accent_color) + ';"></span>' +
                '<input type="text" class="fs-input fs-col-name-input" value="' + esc(s.name) + '" aria-label="Column name">' +
                '<input type="number" min="1" max="500" class="fs-input fs-col-wip-input" value="' + (s.wip_limit || '') + '" placeholder="WIP" aria-label="WIP limit">' +
                '<button type="button" class="fs-btn fs-btn-ghost fs-btn-sm" data-save-stage="' + s.id + '">Save</button>' +
                '<button type="button" class="fs-btn fs-btn-danger fs-btn-sm" data-del-stage="' + s.id + '">×</button>' +
                '</div>';
        }).join('');

        list.querySelectorAll('[data-save-stage]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.getAttribute('data-save-stage');
                var row = list.querySelector('[data-stage-row="' + id + '"]');
                var name = row.querySelector('.fs-col-name-input').value.trim();
                var wipVal = row.querySelector('.fs-col-wip-input').value;
                setBtnLoading(btn, true, '...');
                requestJson(config.endpoints.stages + '/' + id, 'PUT', {
                    name: name,
                    wip_limit: wipVal ? Number(wipVal) : null,
                }).then(function (res) {
                    setBtnLoading(btn, false);
                    if (res.ok) {
                        showToast('success', res.data.message || 'Column saved.');
                        reloadBoard();
                    } else {
                        showToast('error', res.data.message || 'Update failed.');
                    }
                });
            });
        });

        list.querySelectorAll('[data-del-stage]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.getAttribute('data-del-stage');
                if (!window.confirm('Delete this column?')) return;
                requestJson(config.endpoints.stages + '/' + id, 'DELETE').then(function (res) {
                    if (res.ok) {
                        showToast('info', 'Column deleted.');
                        reloadBoard();
                    } else {
                        showToast('error', res.data.message || 'Cannot delete column.');
                    }
                });
            });
        });
    };

    /* drawer open and close handlers */
    var drawer = document.getElementById('boardDrawer');
    var drawerBg = document.getElementById('boardDrawerBg');

    var openDrawer = function (item) {
        document.getElementById('bdId').value = item.id;
        document.getElementById('bdCode').textContent = item.item_code;
        document.getElementById('bdProject').textContent = item.project_title || '';
        document.getElementById('bdTitle').value = item.title || '';
        document.getElementById('bdStage').value = item.stage || 'todo';
        document.getElementById('bdUrgency').value = item.urgency || 'medium';
        document.getElementById('bdKind').value = item.kind || 'task';
        document.getElementById('bdPoints').value = item.estimate_points || '';
        document.getElementById('bdDue').value = item.due_on || '';
        document.getElementById('bdDetails').value = item.details || '';
        ['bdStage', 'bdUrgency', 'bdKind'].forEach(function (id) {
            window.FsSelect?.sync(document.getElementById(id));
        });
        window.FsDate?.sync(document.getElementById('bdDue'));
        drawer?.classList.add('is-open');
        drawerBg?.classList.add('is-open');
        syncScrollLock();
    };

    var closeDrawer = function () {
        drawer?.classList.remove('is-open');
        drawerBg?.classList.remove('is-open');
        syncScrollLock();
    };

    document.getElementById('closeBoardDrawer')?.addEventListener('click', closeDrawer);
    drawerBg?.addEventListener('click', closeDrawer);

    /* render entire board screen */
    var renderAll = function () {
        syncSelectors();
        renderBoard();
        renderColumnManager();
    };

    /* toolbar filter listeners */
    document.getElementById('boardProjectSelect')?.addEventListener('change', function (e) {
        state.project_id = e.target.value;
        reloadBoard();
    });
    document.getElementById('boardKindFilter')?.addEventListener('change', function (e) {
        state.kind = e.target.value;
        reloadBoard();
    });
    document.getElementById('boardUrgencyFilter')?.addEventListener('change', function (e) {
        state.urgency = e.target.value;
        reloadBoard();
    });

    var searchTimer = null;
    document.getElementById('boardSearch')?.addEventListener('input', function (e) {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function () {
            state.q = e.target.value.trim();
            reloadBoard();
        }, 200);
    });

    document.getElementById('openBoardCreateBtn')?.addEventListener('click', function () {
        if (!state.payload.active_project) {
            showToast('info', 'Create a project on the Dashboard first.');
            return;
        }
        toggleModal('boardItemModal', true);
    });

    document.getElementById('openColumnsBtn')?.addEventListener('click', function () {
        if (!state.payload.active_project) {
            showToast('info', 'Create a project on the Dashboard first.');
            return;
        }
        renderColumnManager();
        toggleModal('columnsModal', true);
    });

    /* create item on board */
    document.getElementById('boardCreateForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        var form = e.target;
        var btn = form.querySelector('button[type="submit"]');
        form.querySelectorAll('[data-err]').forEach(function (el) { el.textContent = ''; });
        document.getElementById('boardItemAlert').innerHTML = '';

        var payload = {
            project_id: Number(state.project_id),
            kind: form.kind.value,
            stage: form.stage.value,
            title: form.title.value.trim(),
            urgency: form.urgency.value,
            estimate_points: form.estimate_points.value ? Number(form.estimate_points.value) : null,
            due_on: form.due_on.value || null,
            details: form.details.value.trim(),
        };

        setBtnLoading(btn, true, 'Creating...');
        requestJson(config.endpoints.storeItem, 'POST', payload).then(function (res) {
            setBtnLoading(btn, false);
            if (res.ok) {
                form.reset();
                form.querySelectorAll('select').forEach(function (s) { window.FsSelect?.sync(s); });
                form.querySelectorAll('input[type="date"]').forEach(function (d) { window.FsDate?.sync(d); });
                toggleModal('boardItemModal', false);
                showToast('success', res.data.message || 'Card created.');
                reloadBoard();
            } else {
                var errs = res.data.errors || {};
                Object.keys(errs).forEach(function (k) {
                    var el = form.querySelector('[data-err="' + k + '"]');
                    if (el) el.textContent = errs[k][0];
                });
                document.getElementById('boardItemAlert').innerHTML = '<div class="fs-alert fs-alert-error">' + esc(res.data.message || 'Check required fields.') + '</div>';
            }
        });
    });

    /* add new column submit */
    document.getElementById('addColumnForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        var form = e.target;
        var btn = form.querySelector('button[type="submit"]');
        var payload = {
            project_id: Number(state.project_id),
            name: form.name.value.trim(),
            wip_limit: form.wip_limit.value ? Number(form.wip_limit.value) : null,
            accent_color: form.accent_color.value,
            is_terminal: form.is_terminal.checked,
        };

        setBtnLoading(btn, true, 'Adding...');
        requestJson(config.endpoints.stages, 'POST', payload).then(function (res) {
            setBtnLoading(btn, false);
            if (res.ok) {
                form.reset();
                window.FsSelect?.sync(document.getElementById('newColColor'));
                showToast('success', res.data.message || 'Column added.');
                reloadBoard();
            } else {
                showToast('error', res.data.message || 'Could not add column.');
            }
        });
    });

    /* save card edits from drawer */
    document.getElementById('boardEditForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        var id = document.getElementById('bdId').value;
        var btn = e.target.querySelector('button[type="submit"]');
        var payload = {
            title: document.getElementById('bdTitle').value.trim(),
            stage: document.getElementById('bdStage').value,
            urgency: document.getElementById('bdUrgency').value,
            kind: document.getElementById('bdKind').value,
            estimate_points: document.getElementById('bdPoints').value ? Number(document.getElementById('bdPoints').value) : null,
            due_on: document.getElementById('bdDue').value || null,
            details: document.getElementById('bdDetails').value.trim(),
        };

        setBtnLoading(btn, true, 'Saving...');
        requestJson(config.endpoints.itemsBase + '/' + id, 'PUT', payload).then(function (res) {
            setBtnLoading(btn, false);
            if (res.ok) {
                closeDrawer();
                showToast('success', res.data.message || 'Card updated.');
                reloadBoard();
            } else {
                showToast('error', res.data.message || 'Could not update card.');
            }
        });
    });

    /* delete card from drawer */
    document.getElementById('bdDeleteBtn')?.addEventListener('click', function () {
        var id = document.getElementById('bdId').value;
        if (!window.confirm('Delete this card?')) return;
        requestJson(config.endpoints.itemsBase + '/' + id, 'DELETE').then(function (res) {
            if (res.ok) {
                closeDrawer();
                showToast('info', 'Card deleted.');
                reloadBoard();
            } else {
                showToast('error', res.data.message || 'Could not delete card.');
            }
        });
    });

    renderAll();
})();
