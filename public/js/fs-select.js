/* reusable searchable custom select component */
(function () {
    var openInstance = null;

    var dotMap = {
        highest: '#be123c',
        high: '#e11d48',
        medium: '#b45309',
        low: '#059669',
        lowest: '#64748b',
        done: '#0f766e',
        in_review: '#b45309',
        in_progress: '#1b4f72',
        todo: '#64748b',
        backlog: '#94a3b8',
        bug: '#be123c',
        story: '#0f766e',
        epic: '#b45309',
        task: '#334155',
        scrum: '#132836',
        kanban: '#0f766e',
    };

    /* pick dot color for option */
    var resolveDot = function (option) {
        var val = (option.value || '').toLowerCase();
        if (/^#[0-9a-f]{6}$/i.test(val)) return val;
        if (dotMap[val]) return dotMap[val];
        if (option.dataset && option.dataset.color) return option.dataset.color;
        return null;
    };

    /* close any currently open dropdown */
    var closeOpen = function () {
        if (!openInstance) return;
        openInstance.panel.classList.remove('is-open');
        openInstance.trigger.classList.remove('is-open');
        openInstance.trigger.setAttribute('aria-expanded', 'false');
        openInstance.panel.remove();
        openInstance = null;
    };

    /* compute fixed popup coordinates */
    var positionPanel = function (trigger, panel) {
        var rect = trigger.getBoundingClientRect();
        var minWidth = Math.max(rect.width, 190);
        panel.style.width = Math.min(minWidth, window.innerWidth - 20) + 'px';

        var panelHeight = Math.min(panel.scrollHeight || 260, 290);
        var spaceBelow = window.innerHeight - rect.bottom - 12;
        var spaceAbove = rect.top - 12;
        var openUp = spaceBelow < panelHeight && spaceAbove > spaceBelow;

        var left = rect.left;
        if (left + minWidth > window.innerWidth - 10) {
            left = Math.max(10, window.innerWidth - minWidth - 10);
        }

        panel.style.left = left + 'px';
        if (openUp) {
            panel.style.top = 'auto';
            panel.style.bottom = (window.innerHeight - rect.top + 6) + 'px';
            panel.classList.add('is-up');
        } else {
            panel.style.bottom = 'auto';
            panel.style.top = (rect.bottom + 6) + 'px';
            panel.classList.remove('is-up');
        }
    };

    /* enhance single native select element */
    var enhance = function (select) {
        if (!select || select.dataset.fsEnhanced === '1') {
            if (select && select._fsSync) select._fsSync();
            return;
        }

        select.dataset.fsEnhanced = '1';
        select.classList.add('fs-native-select-hidden');
        select.setAttribute('tabindex', '-1');

        var wrap = document.createElement('div');
        wrap.className = 'fs-dd';
        if (select.classList.contains('fs-stage-select')) wrap.classList.add('is-compact');
        if (select.classList.contains('fs-select-compact')) wrap.classList.add('is-inline');
        if (select.style.maxWidth) wrap.style.maxWidth = select.style.maxWidth;
        if (select.style.minWidth) wrap.style.minWidth = select.style.minWidth;

        select.parentNode.insertBefore(wrap, select);
        wrap.appendChild(select);

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'fs-dd-trigger';
        trigger.setAttribute('aria-haspopup', 'listbox');
        trigger.setAttribute('aria-expanded', 'false');
        trigger.innerHTML =
            '<span class="fs-dd-value"><span class="fs-dd-dot" style="display:none;"></span><span class="fs-dd-text"></span></span>' +
            '<svg class="fs-dd-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>';
        wrap.appendChild(trigger);

        var syncLabel = function () {
            var opt = select.options[select.selectedIndex] || select.options[0];
            var dotEl = trigger.querySelector('.fs-dd-dot');
            var textEl = trigger.querySelector('.fs-dd-text');
            if (!opt) {
                textEl.textContent = 'Select...';
                dotEl.style.display = 'none';
                return;
            }
            textEl.textContent = opt.textContent;
            var dot = resolveDot(opt);
            if (dot) {
                dotEl.style.background = dot;
                dotEl.style.display = 'inline-block';
            } else {
                dotEl.style.display = 'none';
            }
            trigger.disabled = !!select.disabled;
            wrap.classList.toggle('is-disabled', !!select.disabled);
        };

        var buildPanel = function () {
            var panel = document.createElement('div');
            panel.className = 'fs-dd-panel';
            panel.setAttribute('role', 'listbox');

            var searchWrap = document.createElement('div');
            searchWrap.className = 'fs-dd-search-wrap';
            searchWrap.innerHTML =
                '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>' +
                '<input type="text" class="fs-dd-search" placeholder="Search options..." aria-label="Search options">';
            panel.appendChild(searchWrap);

            var list = document.createElement('div');
            list.className = 'fs-dd-list';
            panel.appendChild(list);

            var searchInput = searchWrap.querySelector('.fs-dd-search');
            var activeIdx = -1;

            var getVisibleButtons = function () {
                return Array.prototype.slice.call(list.querySelectorAll('.fs-dd-option'));
            };

            var renderOptions = function (filter) {
                var term = (filter || '').trim().toLowerCase();
                var opts = Array.prototype.slice.call(select.options);
                var matched = opts.filter(function (o) {
                    return !term || o.textContent.toLowerCase().indexOf(term) !== -1;
                });

                list.innerHTML = '';
                activeIdx = -1;

                if (!matched.length) {
                    var empty = document.createElement('div');
                    empty.className = 'fs-dd-empty';
                    empty.textContent = 'No matches found';
                    list.appendChild(empty);
                    return;
                }

                matched.forEach(function (opt) {
                    var item = document.createElement('button');
                    item.type = 'button';
                    item.className = 'fs-dd-option';
                    item.setAttribute('role', 'option');
                    var isSelected = opt.value === select.value && opt.selected;
                    if (isSelected) item.classList.add('is-selected');

                    var dot = resolveDot(opt);
                    var left = document.createElement('span');
                    left.className = 'fs-dd-opt-left';
                    if (dot) {
                        var dotSpan = document.createElement('span');
                        dotSpan.className = 'fs-dd-dot';
                        dotSpan.style.background = dot;
                        left.appendChild(dotSpan);
                    }
                    var label = document.createElement('span');
                    label.className = 'fs-dd-opt-text';
                    label.textContent = opt.textContent;
                    left.appendChild(label);
                    item.appendChild(left);

                    if (isSelected) {
                        var check = document.createElement('span');
                        check.className = 'fs-dd-check';
                        check.textContent = '✓';
                        item.appendChild(check);
                    }

                    item.addEventListener('click', function (ev) {
                        ev.stopPropagation();
                        select.value = opt.value;
                        syncLabel();
                        closeOpen();
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                        trigger.focus();
                    });

                    list.appendChild(item);
                });
            };

            searchInput.addEventListener('input', function () {
                renderOptions(searchInput.value);
                positionPanel(trigger, panel);
            });

            searchInput.addEventListener('keydown', function (ev) {
                var btns = getVisibleButtons();
                if (ev.key === 'Escape') {
                    ev.preventDefault();
                    closeOpen();
                    trigger.focus();
                } else if (ev.key === 'ArrowDown') {
                    ev.preventDefault();
                    if (!btns.length) return;
                    activeIdx = (activeIdx + 1) % btns.length;
                    btns.forEach(function (b, i) { b.classList.toggle('is-active', i === activeIdx); });
                    btns[activeIdx].scrollIntoView({ block: 'nearest' });
                } else if (ev.key === 'ArrowUp') {
                    ev.preventDefault();
                    if (!btns.length) return;
                    activeIdx = (activeIdx - 1 + btns.length) % btns.length;
                    btns.forEach(function (b, i) { b.classList.toggle('is-active', i === activeIdx); });
                    btns[activeIdx].scrollIntoView({ block: 'nearest' });
                } else if (ev.key === 'Enter') {
                    ev.preventDefault();
                    var target = btns[activeIdx >= 0 ? activeIdx : 0];
                    if (target) target.click();
                }
            });

            panel.addEventListener('click', function (ev) { ev.stopPropagation(); });
            renderOptions('');

            return { panel: panel, searchInput: searchInput };
        };

        trigger.addEventListener('click', function (ev) {
            ev.preventDefault();
            ev.stopPropagation();
            if (select.disabled) return;

            if (openInstance && openInstance.select === select) {
                closeOpen();
                return;
            }

            closeOpen();
            var built = buildPanel();
            document.body.appendChild(built.panel);
            positionPanel(trigger, built.panel);
            requestAnimationFrame(function () { built.panel.classList.add('is-open'); });
            trigger.classList.add('is-open');
            trigger.setAttribute('aria-expanded', 'true');
            openInstance = { select: select, trigger: trigger, panel: built.panel };
            setTimeout(function () { built.searchInput.focus(); }, 20);
        });

        select.addEventListener('change', syncLabel);
        select._fsSync = syncLabel;
        syncLabel();
    };

    /* enhance all selects inside scope */
    var enhanceAll = function (root) {
        (root || document).querySelectorAll('select:not([data-native])').forEach(enhance);
    };

    /* global listeners for closing popups */
    document.addEventListener('click', closeOpen);
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && openInstance) closeOpen();
    });
    window.addEventListener('resize', closeOpen);
    window.addEventListener('scroll', function (ev) {
        if (openInstance && ev.target && openInstance.panel.contains(ev.target)) return;
        closeOpen();
    }, true);

    window.FsSelect = {
        enhance: enhance,
        enhanceAll: enhanceAll,
        sync: function (el) {
            if (!el) return;
            if (el.dataset.fsEnhanced !== '1') enhance(el);
            else if (el._fsSync) el._fsSync();
        },
        close: closeOpen,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { enhanceAll(document); });
    } else {
        enhanceAll(document);
    }
})();
