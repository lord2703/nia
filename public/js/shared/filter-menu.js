// Filter drop-downs in the toolbars: partials/filter-menu (a list) and partials/date-menu (a calendar for a range).
// Everything is delegated from document, so menus keep working after navigate.js swaps the page.
var FilterMenu = (function () {
    var MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    var WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'];
    var EDGE_PX = 8;

    var open = null;   // the open .filter-menu
    var cursor = null; // the day the calendar is on: its month is shown, and arrow keys move from it

    function panelOf(menu) { return menu.querySelector('.filter-menu-panel'); }
    function buttonOf(menu) { return menu.querySelector('.btn-filter'); }
    function isDate(menu) { return menu.hasAttribute('data-date-menu'); }

    // ── Opening and closing ──
    function place(menu) {
        var panel = panelOf(menu);
        panel.style.left = '0px';
        var box = menu.getBoundingClientRect();
        var width = panel.offsetWidth;
        var page = document.documentElement.clientWidth;
        // Lines up with the button's left edge, or its right edge when it would leave the screen.
        var left = box.left + width > page - EDGE_PX ? box.right - width : box.left;
        panel.style.left = (Math.max(EDGE_PX, left) - box.left) + 'px';
    }

    function close(refocus) {
        if (!open) return;
        var menu = open;
        open = null;
        menu.classList.remove('is-open');
        panelOf(menu).hidden = true;
        buttonOf(menu).setAttribute('aria-expanded', 'false');
        if (refocus) buttonOf(menu).focus();
    }

    function show(menu) {
        close();
        open = menu;
        menu.classList.add('is-open');
        panelOf(menu).hidden = false;
        buttonOf(menu).setAttribute('aria-expanded', 'true');
        if (isDate(menu)) {
            var range = rangeOf(menu);
            cursor = fromIso(range.to) || fromIso(range.from) || today();
            draw(menu);
        }
        place(menu);
        // The calendar is tall: bring its lower edge into view.
        panelOf(menu).scrollIntoView({ block: 'nearest' });
    }

    // ── Lists ──
    function setLabel(menu, text) {
        menu.querySelector('.filter-menu-label').textContent = text || menu.dataset.name;
        buttonOf(menu).classList.toggle('is-set', !!text);
    }

    // Ticks an option and shows it on the button. The page's own function does the filtering.
    function choose(menu, value) {
        if (!menu) return;
        menu.querySelectorAll('.filter-option').forEach(function (option) {
            var on = option.dataset.value === value;
            option.setAttribute('aria-checked', on ? 'true' : 'false');
            if (on) setLabel(menu, value ? menu.dataset.name + ': ' + option.textContent.trim() : '');
        });
    }

    function moveInList(menu, key) {
        var options = Array.from(menu.querySelectorAll('.filter-option'));
        var at = options.indexOf(document.activeElement);
        var to = { ArrowDown: at + 1, ArrowUp: at === -1 ? options.length - 1 : at - 1, Home: 0, End: options.length - 1 }[key];
        options[(to + options.length) % options.length].focus();
    }

    // ── Dates ──
    function pad(n) { return String(n).padStart(2, '0'); }
    function toIso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
    function today() { var n = new Date(); return new Date(n.getFullYear(), n.getMonth(), n.getDate()); }

    function fromIso(value) {
        var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
        return m ? new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3])) : null;
    }

    function addMonths(d, months) {
        var lastDay = new Date(d.getFullYear(), d.getMonth() + months + 1, 0).getDate();
        return new Date(d.getFullYear(), d.getMonth() + months, Math.min(d.getDate(), lastDay));
    }

    function fieldsOf(menu) { return menu.querySelectorAll('.date-menu-fields input'); }

    function rangeOf(menu) {
        var fields = fieldsOf(menu);
        return { from: fields[0].value, to: fields[1].value };
    }

    function dateText(iso, withYear) {
        var d = fromIso(iso);
        return MONTHS[d.getMonth()].slice(0, 3) + ' ' + d.getDate() + (withYear ? ', ' + d.getFullYear() : '');
    }

    function rangeText(range) {
        if (!fromIso(range.from) && !fromIso(range.to)) return '';
        if (!fromIso(range.to)) return 'From ' + dateText(range.from, true);
        if (!fromIso(range.from)) return 'Until ' + dateText(range.to, true);
        if (range.from === range.to) return dateText(range.from, true);
        return dateText(range.from, range.from.slice(0, 4) !== range.to.slice(0, 4)) + ' – ' + dateText(range.to, true);
    }

    // One change for both fields, so the list reloads once.
    function setRange(menu, from, to) {
        var fields = fieldsOf(menu);
        if (fields[0].value === from && fields[1].value === to) return;
        fields[0].value = from;
        fields[1].value = to;
        fields[0].dispatchEvent(new Event('input', { bubbles: true }));
        fields[0].dispatchEvent(new Event('change', { bubbles: true }));
    }

    // The first click starts a range and the second ends it, whichever of the two days is earlier.
    function pickDay(menu, iso) {
        var range = rangeOf(menu);
        cursor = fromIso(iso);
        if (!range.from || range.to) {
            setRange(menu, iso, '');
            draw(menu);
            return;
        }
        setRange(menu, iso < range.from ? iso : range.from, iso < range.from ? range.from : iso);
        close(true);
    }

    function pickPreset(menu, name) {
        var now = today();
        if (name === 'clear') setRange(menu, '', '');
        else if (name === 'today') setRange(menu, toIso(now), toIso(now));
        else setRange(menu, toIso(new Date(now.getFullYear(), now.getMonth(), 1)), toIso(new Date(now.getFullYear(), now.getMonth() + 1, 0)));
        close(true);
    }

    function nav(step, icon, label) {
        return '<button type="button" class="dp-nav" data-step="' + step + '" aria-label="' + label + '"><i class="fas ' + icon + '" aria-hidden="true"></i></button>';
    }

    function draw(menu) {
        var calendar = menu.querySelector('.dp-inline');
        var active = calendar.contains(document.activeElement) ? document.activeElement : null;
        var step = active ? active.dataset.step : null;
        var range = rangeOf(menu);
        var now = toIso(today());
        var day = new Date(cursor.getFullYear(), cursor.getMonth(), 1);
        day.setDate(1 - day.getDay());

        var html = '<div class="dp-head"><div class="dp-navs">' + nav(-12, 'fa-angles-left', 'Previous year') + nav(-1, 'fa-chevron-left', 'Previous month')
            + '</div><span class="dp-range" aria-live="polite">' + MONTHS[cursor.getMonth()] + ' ' + cursor.getFullYear() + '</span><div class="dp-navs">'
            + nav(1, 'fa-chevron-right', 'Next month') + nav(12, 'fa-angles-right', 'Next year') + '</div></div>'
            + '<div class="dp-grid"><div class="dp-week dp-weekdays" aria-hidden="true">'
            + WEEKDAYS.map(function (w) { return '<span>' + w + '</span>'; }).join('') + '</div>';
        for (var row = 0; row < 6; row++) {
            html += '<div class="dp-week">';
            for (var col = 0; col < 7; col++) {
                var iso = toIso(day);
                var end = iso === range.from || iso === range.to;
                html += '<button type="button" class="dp-day'
                    + (day.getMonth() !== cursor.getMonth() ? ' is-out' : '')
                    + (iso === now ? ' is-today' : '')
                    + (end ? ' is-selected' : '')
                    + (range.from && range.to && iso > range.from && iso < range.to ? ' is-between' : '')
                    + '" data-date="' + iso + '" tabindex="' + (iso === toIso(cursor) ? '0' : '-1') + '" aria-pressed="' + (end ? 'true' : 'false')
                    + '" aria-label="' + MONTHS[day.getMonth()] + ' ' + day.getDate() + ', ' + day.getFullYear() + '">' + day.getDate() + '</button>';
                day.setDate(day.getDate() + 1);
            }
            html += '</div>';
        }
        calendar.innerHTML = html + '</div>';
        menu.querySelector('.date-menu-hint').textContent = range.from && !range.to ? 'Now pick the last day.' : 'Pick the first day.';
        // Keyboard users stay where they were.
        if (active) calendar.querySelector(step ? '[data-step="' + step + '"]' : '[tabindex="0"]').focus();
    }

    function moveInCalendar(menu, key) {
        var days = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[key];
        cursor = days ? new Date(cursor.getFullYear(), cursor.getMonth(), cursor.getDate() + days) : addMonths(cursor, key === 'PageUp' ? -1 : 1);
        draw(menu);
    }

    // Buttons say what the date fields hold: after a load, a change, or a page clearing them itself.
    function sync() {
        document.querySelectorAll('[data-date-menu]').forEach(function (menu) { setLabel(menu, rangeText(rangeOf(menu))); });
    }

    // ── Events ──
    // Before other handlers: a redraw removes the clicked day, and some controls keep their clicks to themselves.
    document.addEventListener('click', function (e) {
        if (open && e.composedPath().indexOf(open) === -1) close();
    }, true);

    document.addEventListener('click', function (e) {
        var menu = e.target.closest && e.target.closest('[data-filter-menu]');
        var el = menu && e.target.closest('button');
        if (!el) return;
        if (el === buttonOf(menu)) {
            if (menu === open) close();
            else show(menu);
        } else if (el.classList.contains('filter-option')) {
            choose(menu, el.dataset.value);
            close(true);
        } else if (el.dataset.date) {
            pickDay(menu, el.dataset.date);
        } else if (el.dataset.step) {
            cursor = addMonths(cursor, Number(el.dataset.step));
            draw(menu);
        } else if (el.dataset.range) {
            pickPreset(menu, el.dataset.range);
        }
    });

    document.addEventListener('keydown', function (e) {
        var menu = e.target.closest && e.target.closest('[data-filter-menu]');
        if (e.key === 'Escape' && open) {
            e.preventDefault();
            e.stopPropagation();
            close(true);
            return;
        }
        if (!menu) return;
        var onButton = e.target === buttonOf(menu);
        var arrow = e.key === 'ArrowDown' || e.key === 'ArrowUp';
        if (onButton && arrow && menu !== open) show(menu);
        if (menu !== open) return;

        if (!isDate(menu) && (arrow || e.key === 'Home' || e.key === 'End')) {
            e.preventDefault();
            moveInList(menu, e.key);
        } else if (isDate(menu) && onButton && arrow) {
            e.preventDefault();
            menu.querySelector('.dp-day[tabindex="0"]').focus();
        } else if (e.target.classList.contains('dp-day') && /^(Arrow|Page)/.test(e.key)) {
            e.preventDefault();
            moveInCalendar(menu, e.key);
        }
    }, true);

    document.addEventListener('focusin', function (e) {
        if (open && !open.contains(e.target)) close();
    });

    // A date typed into a field moves the calendar to it.
    document.addEventListener('input', function (e) {
        var menu = e.target.closest && e.target.closest('[data-date-menu]');
        if (!menu) return;
        sync();
        if (menu !== open || !fromIso(e.target.value)) return;
        cursor = fromIso(e.target.value);
        draw(menu);
    });

    window.addEventListener('resize', function () { if (open) place(open); });
    document.addEventListener('page:loaded', function () { open = null; sync(); });
    sync();

    return { choose: choose, sync: sync };
})();
