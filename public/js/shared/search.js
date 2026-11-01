// Topbar search dropdown for both layouts (partials/topbar-search.blade.php). Results come from
// data-search-url (Admin\SearchController or Collector\SearchController) as
// {groups: [{label, items: [...]}], all: {label, url}}; the links in them are built by the server.
(function () {
    var DEBOUNCE_MS = 250;
    var timer = null;
    var lastQuery = '';
    var request = 0;

    function els() {
        var wrap = document.getElementById('topbarSearch');
        if (!wrap) return null;
        return {
            wrap: wrap,
            btn: document.getElementById('topbarSearchBtn'),
            panel: document.getElementById('topbarSearchPanel'),
            input: document.getElementById('topbarSearchInput'),
            results: document.getElementById('topbarSearchResults'),
        };
    }

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function peso(n) {
        return '₱' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function message(icon, text) {
        return '<div class="tsearch-message"><i class="fas fa-' + icon + '" aria-hidden="true"></i><span>' + text + '</span></div>';
    }

    function hint() {
        return message('lightbulb', 'Type at least 2 letters: a farmer\'s name, a Farmer ID like <strong>F012</strong> or a receipt like <strong>C015</strong>.');
    }

    // On phones the panel spans the screen just under the button (placeUnderButton() in notification.js).
    function place(e) {
        if (typeof placeUnderButton === 'function') placeUnderButton(e.panel, e.btn);
    }

    function open() {
        var e = els();
        if (!e || !e.panel.hidden) return;
        e.panel.hidden = false;
        place(e);
        e.btn.setAttribute('aria-expanded', 'true');
        e.wrap.classList.add('open');
        if (!e.input.value.trim()) e.results.innerHTML = hint();
        e.input.focus();
        e.input.select();
    }

    function close(returnFocus) {
        var e = els();
        if (!e || e.panel.hidden) return;
        e.panel.hidden = true;
        e.btn.setAttribute('aria-expanded', 'false');
        e.wrap.classList.remove('open');
        if (returnFocus) e.btn.focus();
    }

    var AVATAR_ICON = { receipt: 'receipt', pending: 'user-clock' };

    function item(it) {
        var avatar = AVATAR_ICON[it.kind]
            ? '<i class="fas fa-' + AVATAR_ICON[it.kind] + '" aria-hidden="true"></i>'
            : esc(String(it.title || '?').trim().charAt(0).toUpperCase());
        var title = esc(it.title) + (it.amount != null ? ' <span class="tsearch-amount">' + peso(it.amount) + '</span>' : '');
        var sub = esc(it.sub) + (it.flag ? ' · <span class="tsearch-flag">' + esc(it.flag) + '</span>' : '');
        var status = String(it.status || '');
        var a = it.action;

        return '<div class="tsearch-row">'
            + '<a class="tsearch-item" href="' + esc(it.url) + '">'
            + '<span class="tsearch-avatar ' + esc(it.kind) + '">' + avatar + '</span>'
            + '<span class="tsearch-main"><span class="tsearch-title">' + title + '</span><span class="tsearch-sub">' + sub + '</span></span>'
            + (status ? '<span class="tsearch-status ' + esc(status.toLowerCase()) + '">' + esc(status) + '</span>' : '')
            + '</a>'
            + (a ? '<a class="tsearch-action" href="' + esc(a.url) + '" title="' + esc(a.title) + '" aria-label="' + esc(a.title) + '">'
                + '<i class="fas fa-' + esc(a.icon) + '" aria-hidden="true"></i> ' + esc(a.label) + '</a>' : '')
            + '</div>';
    }

    function render(q, data) {
        var e = els();
        var groups = data.groups || [];
        if (!groups.length) {
            e.results.innerHTML = message('search', 'Nothing matches "<strong>' + esc(q) + '</strong>".');
            return;
        }
        e.results.innerHTML = groups.map(function (g) {
            return '<div class="tsearch-group">' + esc(g.label) + '</div>' + g.items.map(item).join('');
        }).join('') + (data.all ? '<a class="tsearch-all" href="' + esc(data.all.url) + '">' + esc(data.all.label) + ' <i class="fas fa-arrow-right" aria-hidden="true"></i></a>' : '');
    }

    function search(q) {
        var e = els();
        if (!e) return;
        if (q.length < 2) {
            lastQuery = '';
            e.results.innerHTML = hint();
            return;
        }
        if (q === lastQuery) return;
        lastQuery = q;
        var mine = ++request;
        e.results.innerHTML = Skeleton.list(3, 'Searching…');

        var url = e.wrap.dataset.searchUrl;
        fetch(url + (url.indexOf('?') === -1 ? '?' : '&') + 'q=' + encodeURIComponent(q), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
            .then(function (r) {
                // Session timed out (EnforcesSessionTimeout): reload into the login page.
                if (r.status === 401 || r.redirected) { window.location.reload(); return null; }
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            })
            .then(function (data) {
                if (data && mine === request) render(q, data);
            })
            .catch(function () {
                if (mine !== request) return;
                lastQuery = '';
                e.results.innerHTML = message('wifi', 'Could not search right now. Please try again.');
            });
    }

    // Up/Down move between the result links; Enter on the box opens the first one.
    function onKey(ev) {
        var e = els();
        if (!e || e.panel.hidden) return;
        if (ev.key === 'Escape') { ev.preventDefault(); ev.stopPropagation(); close(true); return; }

        var list = Array.prototype.slice.call(e.results.querySelectorAll('a'));
        var i = list.indexOf(document.activeElement);
        if (ev.key === 'ArrowDown' && list.length) {
            ev.preventDefault();
            list[Math.min(i + 1, list.length - 1)].focus();
        } else if (ev.key === 'ArrowUp' && list.length) {
            ev.preventDefault();
            if (i <= 0) e.input.focus(); else list[i - 1].focus();
        } else if (ev.key === 'Enter' && document.activeElement === e.input) {
            ev.preventDefault();
            clearTimeout(timer);
            if (list.length) list[0].click();
            else search(e.input.value.trim());
        }
    }

    function init() {
        var e = els();
        if (!e || e.wrap.dataset.bound) return;
        e.wrap.dataset.bound = '1';
        lastQuery = '';

        e.btn.addEventListener('click', function (ev) {
            ev.stopPropagation();
            if (e.panel.hidden) open(); else close(false);
        });
        e.panel.addEventListener('click', function (ev) { ev.stopPropagation(); });
        e.input.addEventListener('input', function () {
            clearTimeout(timer);
            var q = e.input.value.trim();
            timer = setTimeout(function () { search(q); }, DEBOUNCE_MS);
        });
        e.wrap.addEventListener('keydown', onKey);
    }

    document.addEventListener('click', function () { close(false); });
    window.addEventListener('resize', function () { var e = els(); if (e && !e.panel.hidden) place(e); });

    // "/" opens the search from anywhere except while typing in a field.
    document.addEventListener('keydown', function (ev) {
        if (ev.key !== '/' || ev.ctrlKey || ev.metaKey || ev.altKey) return;
        var t = ev.target;
        if (t && (t.isContentEditable || /^(INPUT|TEXTAREA|SELECT)$/.test(t.tagName))) return;
        if (!els()) return;
        ev.preventDefault();
        open();
    });

    document.addEventListener('DOMContentLoaded', init);
    // The topbar stays in place between pages; a new page starts with an empty search.
    document.addEventListener('page:loaded', function () {
        var e = els();
        if (e) e.input.value = '';
        lastQuery = '';
    });
})();
