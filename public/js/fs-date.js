/* reusable custom date picker component */
(function () {
    var openPicker = null;
    var months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    var shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    var weekdays = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];

    /* pad number with leading zero */
    var pad = function (n) {
        return n < 10 ? '0' + n : String(n);
    };

    /* format date object to iso */
    var toIso = function (d) {
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    };

    /* parse iso string safely */
    var parseIso = function (val) {
        if (!val || !/^\d{4}-\d{2}-\d{2}$/.test(val)) return null;
        var p = val.split('-');
        return new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
    };

    /* format readable trigger label */
    var formatDisplay = function (val) {
        var d = parseIso(val);
        if (!d) return '';
        return shortMonths[d.getMonth()] + ' ' + d.getDate() + ', ' + d.getFullYear();
    };

    /* close active calendar popover */
    var closeOpen = function () {
        if (!openPicker) return;
        openPicker.panel.classList.remove('is-open');
        openPicker.trigger.classList.remove('is-open');
        openPicker.panel.remove();
        openPicker = null;
    };

    /* position popup inside viewport */
    var positionPanel = function (trigger, panel) {
        var rect = trigger.getBoundingClientRect();
        var width = 296;
        var height = 342;
        var spaceBelow = window.innerHeight - rect.bottom - 12;
        var spaceAbove = rect.top - 12;
        var openUp = spaceBelow < height && spaceAbove > spaceBelow;

        var left = rect.left;
        if (left + width > window.innerWidth - 10) {
            left = Math.max(10, window.innerWidth - width - 10);
        }

        panel.style.width = width + 'px';
        panel.style.left = left + 'px';
        if (openUp) {
            panel.style.top = 'auto';
            panel.style.bottom = (window.innerHeight - rect.top + 8) + 'px';
            panel.classList.add('is-up');
        } else {
            panel.style.bottom = 'auto';
            panel.style.top = (rect.bottom + 8) + 'px';
            panel.classList.remove('is-up');
        }
    };

    /* enhance single native date input */
    var enhance = function (input) {
        if (!input || input.dataset.fsDateEnhanced === '1') {
            if (input && input._fsDateSync) input._fsDateSync();
            return;
        }

        input.dataset.fsDateEnhanced = '1';
        input.classList.add('fs-native-select-hidden');
        input.setAttribute('tabindex', '-1');

        var wrap = document.createElement('div');
        wrap.className = 'fs-dp';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'fs-dp-trigger';
        trigger.innerHTML =
            '<span class="fs-dp-text is-placeholder">Select due date</span>' +
            '<span class="fs-dp-icons">' +
            '<span class="fs-dp-clear" role="button" aria-label="Clear date" style="display:none;">×</span>' +
            '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
            '<rect x="3" y="4" width="18" height="18" rx="3"/>' +
            '<line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>' +
            '<line x1="3" y1="10" x2="21" y2="10"/></svg></span>';
        wrap.appendChild(trigger);

        var textEl = trigger.querySelector('.fs-dp-text');
        var clearEl = trigger.querySelector('.fs-dp-clear');

        var syncLabel = function () {
            var formatted = formatDisplay(input.value);
            if (formatted) {
                textEl.textContent = formatted;
                textEl.classList.remove('is-placeholder');
                clearEl.style.display = 'inline-flex';
            } else {
                textEl.textContent = 'Select due date';
                textEl.classList.add('is-placeholder');
                clearEl.style.display = 'none';
            }
        };

        var applyDate = function (iso) {
            input.value = iso || '';
            syncLabel();
            input.dispatchEvent(new Event('change', { bubbles: true }));
            closeOpen();
        };

        clearEl.addEventListener('click', function (ev) {
            ev.stopPropagation();
            applyDate('');
        });

        var buildCalendar = function () {
            var today = new Date();
            var todayIso = toIso(today);
            var selected = parseIso(input.value);
            var viewYear = selected ? selected.getFullYear() : today.getFullYear();
            var viewMonth = selected ? selected.getMonth() : today.getMonth();
            var mode = 'days';

            var panel = document.createElement('div');
            panel.className = 'fs-dp-panel';
            panel.addEventListener('click', function (ev) { ev.stopPropagation(); });

            var render = function () {
                panel.innerHTML = '';

                /* calendar header bar */
                var header = document.createElement('div');
                header.className = 'fs-dp-header';

                var prevBtn = document.createElement('button');
                prevBtn.type = 'button';
                prevBtn.className = 'fs-dp-nav';
                prevBtn.innerHTML = '‹';
                prevBtn.setAttribute('aria-label', 'Previous');
                prevBtn.addEventListener('click', function () {
                    if (mode === 'months') {
                        viewYear--;
                    } else {
                        viewMonth--;
                        if (viewMonth < 0) { viewMonth = 11; viewYear--; }
                    }
                    render();
                });

                var titleBtn = document.createElement('button');
                titleBtn.type = 'button';
                titleBtn.className = 'fs-dp-title';
                titleBtn.textContent = mode === 'months'
                    ? String(viewYear)
                    : months[viewMonth] + ' ' + viewYear;
                titleBtn.addEventListener('click', function () {
                    mode = mode === 'days' ? 'months' : 'days';
                    render();
                });

                var nextBtn = document.createElement('button');
                nextBtn.type = 'button';
                nextBtn.className = 'fs-dp-nav';
                nextBtn.innerHTML = '›';
                nextBtn.setAttribute('aria-label', 'Next');
                nextBtn.addEventListener('click', function () {
                    if (mode === 'months') {
                        viewYear++;
                    } else {
                        viewMonth++;
                        if (viewMonth > 11) { viewMonth = 0; viewYear++; }
                    }
                    render();
                });

                header.appendChild(prevBtn);
                header.appendChild(titleBtn);
                header.appendChild(nextBtn);
                panel.appendChild(header);

                if (mode === 'months') {
                    var mGrid = document.createElement('div');
                    mGrid.className = 'fs-dp-months';
                    shortMonths.forEach(function (label, idx) {
                        var mBtn = document.createElement('button');
                        mBtn.type = 'button';
                        mBtn.className = 'fs-dp-month' + (idx === viewMonth ? ' is-selected' : '');
                        mBtn.textContent = label;
                        mBtn.addEventListener('click', function () {
                            viewMonth = idx;
                            mode = 'days';
                            render();
                        });
                        mGrid.appendChild(mBtn);
                    });
                    panel.appendChild(mGrid);
                } else {
                    var wk = document.createElement('div');
                    wk.className = 'fs-dp-weekdays';
                    weekdays.forEach(function (d) {
                        var s = document.createElement('span');
                        s.textContent = d;
                        wk.appendChild(s);
                    });
                    panel.appendChild(wk);

                    var grid = document.createElement('div');
                    grid.className = 'fs-dp-grid';

                    var firstDay = new Date(viewYear, viewMonth, 1).getDay();
                    var daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
                    var daysInPrev = new Date(viewYear, viewMonth, 0).getDate();

                    for (var i = 0; i < 42; i++) {
                        var cellDate;
                        var isMuted = false;

                        if (i < firstDay) {
                            cellDate = new Date(viewYear, viewMonth - 1, daysInPrev - firstDay + 1 + i);
                            isMuted = true;
                        } else if (i >= firstDay + daysInMonth) {
                            cellDate = new Date(viewYear, viewMonth + 1, i - (firstDay + daysInMonth) + 1);
                            isMuted = true;
                        } else {
                            cellDate = new Date(viewYear, viewMonth, i - firstDay + 1);
                        }

                        (function (dt, muted) {
                            var iso = toIso(dt);
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'fs-dp-day';
                            if (muted) btn.classList.add('is-muted');
                            if (iso === todayIso) btn.classList.add('is-today');
                            if (input.value === iso) btn.classList.add('is-selected');
                            btn.textContent = String(dt.getDate());
                            btn.addEventListener('click', function () { applyDate(iso); });
                            grid.appendChild(btn);
                        })(cellDate, isMuted);
                    }

                    panel.appendChild(grid);
                }

                /* quick preset footer buttons */
                var footer = document.createElement('div');
                footer.className = 'fs-dp-footer';

                var addDays = function (offset) {
                    var d = new Date(today.getFullYear(), today.getMonth(), today.getDate() + offset);
                    return toIso(d);
                };

                [
                    { label: 'Today', val: addDays(0) },
                    { label: 'Tomorrow', val: addDays(1) },
                    { label: '+7d', val: addDays(7) },
                ].forEach(function (preset) {
                    var pBtn = document.createElement('button');
                    pBtn.type = 'button';
                    pBtn.className = 'fs-dp-preset';
                    pBtn.textContent = preset.label;
                    pBtn.addEventListener('click', function () { applyDate(preset.val); });
                    footer.appendChild(pBtn);
                });

                var clrBtn = document.createElement('button');
                clrBtn.type = 'button';
                clrBtn.className = 'fs-dp-clear-btn';
                clrBtn.textContent = 'Clear';
                clrBtn.addEventListener('click', function () { applyDate(''); });
                footer.appendChild(clrBtn);

                panel.appendChild(footer);
            };

            render();
            return panel;
        };

        trigger.addEventListener('click', function (ev) {
            ev.preventDefault();
            ev.stopPropagation();

            if (openPicker && openPicker.input === input) {
                closeOpen();
                return;
            }

            closeOpen();
            var panel = buildCalendar();
            document.body.appendChild(panel);
            positionPanel(trigger, panel);
            requestAnimationFrame(function () { panel.classList.add('is-open'); });
            trigger.classList.add('is-open');
            openPicker = { input: input, trigger: trigger, panel: panel };
        });

        input.addEventListener('change', syncLabel);
        input._fsDateSync = syncLabel;
        syncLabel();
    };

    /* enhance all date inputs inside root */
    var enhanceAll = function (root) {
        (root || document).querySelectorAll('input[type="date"]:not([data-native])').forEach(enhance);
    };

    document.addEventListener('click', closeOpen);
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && openPicker) closeOpen();
    });
    window.addEventListener('resize', closeOpen);

    window.FsDate = {
        enhance: enhance,
        enhanceAll: enhanceAll,
        sync: function (el) {
            if (!el) return;
            if (el.dataset.fsDateEnhanced !== '1') enhance(el);
            else if (el._fsDateSync) el._fsDateSync();
        },
        close: closeOpen,
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { enhanceAll(document); });
    } else {
        enhanceAll(document);
    }
})();
