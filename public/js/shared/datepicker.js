// Calendar pop-up for every <input type="date">. The input stays the real field, so typing a date, the saved format,
// validation and the change events all work as they did; the calendar only sets its value.
// Phones keep their own date wheel, which is easier by touch, and so does a browser whose built-in calendar button
// can't be hidden (Firefox, Safari).
(function () {
    var usable = window.matchMedia('(pointer: fine)').matches
        && window.CSS && CSS.supports('selector(::-webkit-calendar-picker-indicator)');
    if (!usable) return;

    document.documentElement.classList.add('dp-on');

    var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    var WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
    var YEARS_PER_PAGE = 12;
    var BIRTH_YEARS_AGO = 40;
    var ICON_ZONE_PX = 38;
    var GAP_PX = 6;
    var EDGE_PX = 8;

    var popup = null;
    var input = null;
    var view = 'days';
    var cursor = null; // the date the calendar is showing: its month, its year, and the day keyboard focus is on
    var opensBelow = true;

    function pad(n) { return String(n).padStart(2, '0'); }
    function toIso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function today() { var n = new Date(); return new Date(n.getFullYear(), n.getMonth(), n.getDate()); }

    function fromIso(value) {
        var m = /^(\d{4,})-(\d{2})-(\d{2})$/.exec(value || '');
        if (!m) return null;
        var d = new Date(2000, Number(m[2]) - 1, Number(m[3]));
        d.setFullYear(Number(m[1]));
        return d;
    }

    function isBirthDate() { return input.name === 'date_of_birth'; }

    // A birth date has to be before today (FarmerHelper's rules), so the calendar doesn't offer anything later.
    function limits() {
        var max = input.max || '';
        if (isBirthDate()) {
            var yesterday = today();
            yesterday.setDate(yesterday.getDate() - 1);
            var last = toIso(yesterday);
            if (!max || last < max) max = last;
        }
        return { min: input.min || '', max: max };
    }

    function allowed(iso) {
        var l = limits();
        return (!l.min || iso >= l.min) && (!l.max || iso <= l.max);
    }

    // Whether any day between two dates can be picked: decides if a whole month or year is greyed out.
    function rangeAllowed(first, last) {
        var l = limits();
        return (!l.max || toIso(first) <= l.max) && (!l.min || toIso(last) >= l.min);
    }

    function clampToLimits(d) {
        var l = limits();
        var iso = toIso(d);
        if (l.max && iso > l.max) return fromIso(l.max);
        if (l.min && iso < l.min) return fromIso(l.min);
        return d;
    }

    // Moves by whole months or years; the 31st becomes the last day of a shorter month.
    function shifted(d, months) {
        var day = d.getDate();
        var next = new Date(d.getFullYear(), d.getMonth(), 1);
        next.setFullYear(d.getFullYear());
        next.setMonth(d.getMonth() + months);
        var lastDay = new Date(next.getFullYear(), next.getMonth() + 1, 0).getDate();
        next.setDate(Math.min(day, lastDay));
        return next;
    }

    function pageStart(year) { return Math.floor(year / YEARS_PER_PAGE) * YEARS_PER_PAGE; }

    function button(cls, attrs, html) {
        return '<button type="button" class="' + cls + '" ' + attrs + '>' + html + '</button>';
    }

    function headHtml() {
        var y = cursor.getFullYear();
        var chevron = '<i class="fas fa-chevron-down" aria-hidden="true"></i>';
        var title;
        var unit;
        if (view === 'days') {
            title = button('dp-title', 'data-go="months" data-key="to-months" aria-label="Choose month, ' + MONTHS[cursor.getMonth()] + '"', MONTHS[cursor.getMonth()] + chevron)
                + button('dp-title', 'data-go="years" data-key="to-years" aria-label="Choose year, ' + y + '"', y + chevron);
            unit = 'month';
        } else if (view === 'months') {
            title = button('dp-title', 'data-go="years" data-key="to-years" aria-label="Choose year, ' + y + '"', y + chevron);
            unit = 'year';
        } else {
            var start = pageStart(y);
            title = '<span class="dp-range">' + start + ' &ndash; ' + (start + YEARS_PER_PAGE - 1) + '</span>';
            unit = 'years';
        }
        return '<div class="dp-head"><div class="dp-titles">' + title + '</div><div class="dp-navs">'
            + button('dp-nav', 'data-step="-1" data-key="prev" aria-label="Previous ' + unit + '"' + (stepAllowed(-1) ? '' : ' disabled'), '<i class="fas fa-chevron-left" aria-hidden="true"></i>')
            + button('dp-nav', 'data-step="1" data-key="next" aria-label="Next ' + unit + '"' + (stepAllowed(1) ? '' : ' disabled'), '<i class="fas fa-chevron-right" aria-hidden="true"></i>')
            + '</div></div>';
    }

    function daysHtml() {
        var selected = input.value;
        var now = toIso(today());
        var day = new Date(cursor.getFullYear(), cursor.getMonth(), 1);
        day.setFullYear(cursor.getFullYear());
        day.setDate(1 - day.getDay());
        var html = '<div class="dp-week dp-weekdays" role="row">' + WEEKDAYS.map(function (w) {
            return '<span role="columnheader">' + w + '</span>';
        }).join('') + '</div>';
        var cursorIso = toIso(cursor);
        for (var row = 0; row < 6; row++) {
            html += '<div class="dp-week" role="row">';
            for (var col = 0; col < 7; col++) {
                var iso = toIso(day);
                var cls = 'dp-day'
                    + (day.getMonth() !== cursor.getMonth() ? ' is-out' : '')
                    + (iso === now ? ' is-today' : '')
                    + (iso === selected ? ' is-selected' : '');
                var ok = allowed(iso);
                html += button(cls, 'role="gridcell" data-date="' + iso + '" tabindex="' + (iso === cursorIso ? '0' : '-1') + '"'
                    + ' aria-label="' + MONTHS[day.getMonth()] + ' ' + day.getDate() + ', ' + day.getFullYear() + '"'
                    + (iso === selected ? ' aria-selected="true"' : '')
                    + (ok ? '' : ' aria-disabled="true"'), day.getDate());
                day.setDate(day.getDate() + 1);
            }
            html += '</div>';
        }
        return '<div class="dp-grid" role="grid">' + html + '</div>';
    }

    function monthsHtml() {
        var y = cursor.getFullYear();
        var selected = fromIso(input.value);
        var now = today();
        return '<div class="dp-cells">' + MONTHS.map(function (name, i) {
            var first = new Date(y, i, 1);
            first.setFullYear(y);
            var last = new Date(y, i + 1, 0);
            last.setFullYear(y);
            var cls = 'dp-cell'
                + (now.getFullYear() === y && now.getMonth() === i ? ' is-today' : '')
                + (selected && selected.getFullYear() === y && selected.getMonth() === i ? ' is-selected' : '');
            return button(cls, 'data-month="' + i + '" tabindex="' + (i === cursor.getMonth() ? '0' : '-1') + '" aria-label="' + name + ' ' + y + '"'
                + (rangeAllowed(first, last) ? '' : ' aria-disabled="true"'), name.slice(0, 3));
        }).join('') + '</div>';
    }

    function yearsHtml() {
        var start = pageStart(cursor.getFullYear());
        var selected = fromIso(input.value);
        var html = '';
        for (var y = start; y < start + YEARS_PER_PAGE; y++) {
            var first = new Date(y, 0, 1);
            first.setFullYear(y);
            var last = new Date(y, 11, 31);
            last.setFullYear(y);
            var cls = 'dp-cell'
                + (y === today().getFullYear() ? ' is-today' : '')
                + (selected && selected.getFullYear() === y ? ' is-selected' : '');
            html += button(cls, 'data-year="' + y + '" tabindex="' + (y === cursor.getFullYear() ? '0' : '-1') + '"'
                + (rangeAllowed(first, last) ? '' : ' aria-disabled="true"'), y);
        }
        return '<div class="dp-cells">' + html + '</div>';
    }

    function footHtml() {
        var clear = input.value ? button('dp-link', 'data-action="clear" data-key="clear"', 'Clear') : '';
        var now = allowed(toIso(today())) ? button('dp-link dp-link-today', 'data-action="today" data-key="today"', 'Today') : '';
        return clear || now ? '<div class="dp-foot">' + clear + now + '</div>' : '';
    }

    function stepMonths() {
        return view === 'days' ? 1 : (view === 'months' ? 12 : 12 * YEARS_PER_PAGE);
    }

    function stepAllowed(direction) {
        var y = cursor.getFullYear();
        var first, last;
        if (view === 'days') {
            first = new Date(y, cursor.getMonth() + direction, 1);
            last = new Date(y, cursor.getMonth() + direction + 1, 0);
        } else if (view === 'months') {
            first = new Date(y + direction, 0, 1);
            last = new Date(y + direction, 11, 31);
        } else {
            var start = pageStart(y) + direction * YEARS_PER_PAGE;
            first = new Date(start, 0, 1);
            last = new Date(start + YEARS_PER_PAGE - 1, 11, 31);
        }
        return rangeAllowed(first, last);
    }

    function render() {
        // Keyboard users stay on the same control across a redraw; with a mouse, focus stays in the input for typing.
        var active = popup.contains(document.activeElement) ? document.activeElement : null;
        var key = active ? active.dataset.key : null;
        var body = view === 'days' ? daysHtml() : (view === 'months' ? monthsHtml() : yearsHtml());
        popup.innerHTML = headHtml() + '<div class="dp-body">' + body + '</div>' + footHtml();
        if (active) focusInside(key);
    }

    function focusInside(key) {
        var el = (key && popup.querySelector('[data-key="' + key + '"]:not([disabled])')) || popup.querySelector('[tabindex="0"]');
        if (el) el.focus();
    }

    // chooseSide is off while using the calendar, so it doesn't jump to the other side of the field between views.
    function position(chooseSide) {
        var r = input.getBoundingClientRect();
        var w = popup.offsetWidth;
        var h = popup.offsetHeight;
        var vw = document.documentElement.clientWidth;
        var vh = window.innerHeight;
        popup.style.left = Math.max(EDGE_PX, Math.min(r.left, vw - w - EDGE_PX)) + 'px';

        if (chooseSide) {
            var below = vh - r.bottom - GAP_PX - EDGE_PX;
            var above = r.top - GAP_PX - EDGE_PX;
            opensBelow = below >= h || below >= above;
        }
        // Anchored by the edge next to the field, so a view with no footer doesn't move away from it.
        // In a window too short for either side it overlaps the field rather than leaving the screen.
        if (opensBelow) {
            popup.style.bottom = 'auto';
            popup.style.top = Math.max(EDGE_PX, Math.min(r.bottom + GAP_PX, vh - h - EDGE_PX)) + 'px';
        } else {
            popup.style.top = 'auto';
            popup.style.bottom = Math.max(EDGE_PX, Math.min(vh - r.top + GAP_PX, vh - h - EDGE_PX)) + 'px';
        }
    }

    function open(target, moveFocus) {
        if (input === target && !moveFocus) return;
        input = target;
        if (!popup) {
            popup = document.createElement('div');
            popup.className = 'dp';
            popup.setAttribute('role', 'dialog');
            popup.setAttribute('aria-label', 'Choose a date');
            popup.addEventListener('mousedown', function (e) { e.preventDefault(); });
            popup.addEventListener('click', onPopupClick);
            popup.addEventListener('keydown', onPopupKeydown);
        }
        // Last in <body>, so it sits above a pop-up that uses the same z-index.
        document.body.appendChild(popup);

        var value = fromIso(input.value);
        // Nobody's birth date is near today, so an empty one starts on the years.
        if (!value && isBirthDate()) {
            view = 'years';
            cursor = shifted(today(), -12 * BIRTH_YEARS_AGO);
        } else {
            view = 'days';
            cursor = value || today();
        }
        cursor = clampToLimits(cursor);
        render();
        position(true);
        if (moveFocus) focusInside();
    }

    function close(refocus) {
        if (!input) return;
        var was = input;
        input = null;
        popup.remove();
        if (refocus) was.focus();
    }

    function commit(value) {
        var target = input;
        var changed = target.value !== value;
        close(true);
        if (!changed) return;
        target.value = value;
        target.dispatchEvent(new Event('input', { bubbles: true }));
        target.dispatchEvent(new Event('change', { bubbles: true }));
    }

    function redraw() {
        render();
        position();
    }

    function onPopupClick(e) {
        var el = e.target.closest('button');
        if (!el || el.disabled || el.getAttribute('aria-disabled') === 'true') return;
        if (el.dataset.date) {
            commit(el.dataset.date);
        } else if (el.dataset.month) {
            cursor = clampToLimits(shifted(cursor, Number(el.dataset.month) - cursor.getMonth()));
            view = 'days';
            redraw();
        } else if (el.dataset.year) {
            cursor = clampToLimits(shifted(cursor, 12 * (Number(el.dataset.year) - cursor.getFullYear())));
            view = 'months';
            redraw();
        } else if (el.dataset.go) {
            view = el.dataset.go;
            redraw();
        } else if (el.dataset.step) {
            cursor = clampToLimits(shifted(cursor, Number(el.dataset.step) * stepMonths()));
            redraw();
        } else if (el.dataset.action === 'clear') {
            commit('');
        } else if (el.dataset.action === 'today') {
            commit(toIso(today()));
        }
    }

    // How far an arrow key moves on each view. Days: one day or a week. Months and years: one cell or a row of three.
    function arrowMove(key) {
        var across = { ArrowLeft: -1, ArrowRight: 1 }[key];
        var down = { ArrowUp: -1, ArrowDown: 1 }[key];
        if (!across && !down) return null;
        if (view === 'days') {
            var next = new Date(cursor);
            next.setDate(next.getDate() + (across || down * 7));
            return next;
        }
        var cells = across || down * 3;
        return shifted(cursor, view === 'months' ? cells : cells * 12);
    }

    function onPopupKeydown(e) {
        var next = arrowMove(e.key);
        if (e.key === 'Tab') {
            // Stays inside the calendar until Escape or a choice closes it.
            var stops = Array.prototype.filter.call(popup.querySelectorAll('button'), function (b) {
                return !b.disabled && b.tabIndex !== -1;
            });
            var at = stops.indexOf(document.activeElement);
            e.preventDefault();
            stops[(at + (e.shiftKey ? -1 : 1) + stops.length) % stops.length].focus();
            return;
        }
        if (view === 'days' && (e.key === 'Home' || e.key === 'End')) {
            next = new Date(cursor);
            next.setDate(next.getDate() + (e.key === 'Home' ? -next.getDay() : 6 - next.getDay()));
        }
        if (e.key === 'PageUp' || e.key === 'PageDown') {
            var direction = e.key === 'PageUp' ? -1 : 1;
            next = shifted(cursor, direction * (e.shiftKey && view === 'days' ? 12 : stepMonths()));
        }
        if (!next) return;
        e.preventDefault();
        cursor = clampToLimits(next);
        redraw();
        focusInside();
    }

    function isDateInput(el) {
        return el && el.tagName === 'INPUT' && el.type === 'date' && !el.disabled && !el.readOnly
            && !el.hasAttribute('data-own-calendar'); // partials/date-menu draws one itself
    }

    document.addEventListener('click', function (e) {
        if (!isDateInput(e.target)) return;
        e.preventDefault();
        var onIcon = e.target.getBoundingClientRect().right - e.clientX <= ICON_ZONE_PX;
        if (input === e.target) {
            if (onIcon) close();
            return;
        }
        if (document.activeElement !== e.target) e.target.focus();
        open(e.target, false);
    });

    document.addEventListener('keydown', function (e) {
        if (input && e.key === 'Escape') {
            // Stops here so keyboard.js doesn't also close the pop-up this field is in.
            e.preventDefault();
            e.stopPropagation();
            close(true);
            return;
        }
        if (isDateInput(e.target) && (e.key === 'F4' || (e.altKey && e.key === 'ArrowDown'))) {
            e.preventDefault();
            open(e.target, true);
        }
    }, true);

    // Typing a date moves the calendar to it.
    document.addEventListener('input', function (e) {
        if (!input || e.target !== input) return;
        var value = fromIso(input.value);
        if (value) {
            cursor = value;
            view = 'days';
        }
        redraw();
    });

    document.addEventListener('mousedown', function (e) {
        if (input && e.target !== input && !popup.contains(e.target)) close();
    }, true);

    document.addEventListener('focusin', function (e) {
        if (input && e.target !== input && !popup.contains(e.target)) close();
    });

    function follow() {
        if (!input) return;
        var r = input.getBoundingClientRect();
        if (!input.isConnected || input.offsetParent === null || r.bottom < 0 || r.top > window.innerHeight) {
            close();
            return;
        }
        position(true);
    }

    window.addEventListener('scroll', follow, true);
    window.addEventListener('resize', follow);
    document.addEventListener('page:loaded', function () { close(); });
})();
