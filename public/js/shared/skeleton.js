// Loading skeletons (css/shared/skeleton.css), shaped like the page that is coming.
// Staff pages: boot() shows one in the content area while the page first loads; navigate.js shows one on every switch.
// Public and sign-in pages: boot('home'|'privacy'|'register'|'auth') covers the window while the page loads, and
// again when a link leaves for another page, until the browser gets there.
window.Skeleton = (function () {
    var LOAD_FAILSAFE_MS = 3000;
    var LEAVE_FAILSAFE_MS = 15000;
    var booted = false;
    var bootFailsafe = null;

    function bar(width, height) {
        return '<span class="skel-bar" style="width:' + width + ';height:' + (height || 12) + 'px"></span>';
    }

    function times(n, fn) {
        var out = '';
        for (var i = 0; i < n; i++) out += fn(i);
        return out;
    }

    function card(inner, extraClass) {
        return '<div class="skel-card ' + (extraClass || '') + '">' + inner + '</div>';
    }

    function stats() {
        return '<div class="skel-grid skel-stats">' + times(4, function () {
            return card('<div class="skel-stack">' + bar('55%') + bar('70%', 24) + bar('45%', 10) + '</div><span class="skel-bar skel-tile"></span>', 'skel-stat');
        }) + '</div>';
    }

    function pills(count) {
        return card('<div class="skel-pills">' + times(count, function () { return bar('96px', 26); }) + '</div>', 'skel-toolbar');
    }

    function searchBar() {
        return card('<div class="skel-pills">' + bar('44%', 34) + bar('96px', 34) + bar('96px', 34) + '</div>', 'skel-toolbar');
    }

    function row() {
        return '<div class="skel-row">' + bar('9%') + bar('22%') + bar('13%') + bar('15%') + bar('11%') + bar('12%') + '</div>';
    }

    function table(rows) {
        return card('<div class="skel-thead"></div>' + times(rows, row), 'skel-table');
    }

    function field() {
        return '<div class="skel-stack">' + bar('32%', 10) + bar('100%', 40) + '</div>';
    }

    function formCard(fields) {
        return card('<div class="skel-stack skel-card-head">' + bar('34%', 18) + bar('52%', 11) + '</div>'
            + '<div class="skel-grid skel-fields">' + times(fields, field) + '</div>' + bar('150px', 40), 'skel-pad');
    }

    function reportCard() {
        return card('<span class="skel-bar skel-tile"></span><div class="skel-stack">' + bar('100%', 16) + bar('65%', 16)
            + bar('100%', 10) + bar('85%', 10) + '</div>' + bar('110px', 34), 'skel-pad skel-report');
    }

    function headerBar() {
        return '<div class="skel-site-header"><span class="skel-bar skel-circle"></span>' + bar('130px', 16) + '<span class="skel-grow"></span>' + bar('84px') + bar('96px', 34) + '</div>';
    }

    var SHAPES = {
        // Staff pages.
        dashboard: function () {
            return pills(5) + stats() + card('<div class="skel-stack">' + bar('32%', 18) + '<span class="skel-bar skel-chart"></span></div>', 'skel-pad') + table(4);
        },
        table: function () { return pills(3) + searchBar() + table(7); },
        statsTable: function () { return stats() + searchBar() + table(7); },
        cards: function () {
            return pills(5) + '<div class="skel-grid skel-reports">' + times(6, reportCard) + '</div>';
        },
        form: function () { return formCard(6) + formCard(4); },

        // Public and sign-in pages (full window).
        home: function () {
            return headerBar() + '<div class="skel-hero skel-on-dark"><div class="skel-container skel-stack">' + bar('62%', 42) + bar('42%', 42) + bar('55%', 15) + bar('100%', 54) + '</div></div>'
                + '<div class="skel-container skel-grid skel-stats skel-band">' + times(4, function () { return '<div class="skel-stack">' + bar('50%', 26) + bar('70%', 11) + '</div>'; }) + '</div>'
                + '<div class="skel-container skel-stack skel-section">' + bar('30%', 22) + bar('100%') + bar('92%') + bar('70%') + '</div>';
        },
        privacy: function () {
            return headerBar() + '<div class="skel-hero skel-hero-short skel-on-dark"><div class="skel-container skel-stack">' + bar('44%', 34) + bar('60%', 14) + '</div></div>'
                + '<div class="skel-container skel-narrow skel-stack skel-section">' + times(3, function () { return bar('38%', 20) + bar('100%') + bar('96%') + bar('88%') + bar('60%'); }) + '</div>';
        },
        register: function () {
            return headerBar() + '<div class="skel-container skel-stack skel-section">' + bar('38%', 28) + bar('56%', 13) + formCard(8) + '</div>';
        },
        auth: function () {
            return '<div class="skel-auth"><div class="skel-auth-side skel-on-dark">' + '<span class="skel-bar skel-logo"></span><span class="skel-grow"></span><div class="skel-stack">' + bar('56%', 44) + bar('74%', 15) + '</div></div>'
                + '<div class="skel-auth-form"><div class="skel-stack">' + bar('58%', 30) + bar('76%', 14) + '<span class="skel-gap"></span>' + field() + field() + '<span class="skel-gap"></span>' + bar('100%', 50) + '</div></div></div>';
        },
    };

    function html(shape) {
        return '<div class="skel" role="status" aria-label="Loading"><div class="skel-body" aria-hidden="true">' + SHAPES[shape]() + '</div></div>';
    }

    // Which staff skeleton to show for an address.
    function staffShape(path) {
        if (/\/dashboard$/.test(path)) return 'dashboard';
        if (/\/(farmers\/register|record|settings|profile)$/.test(path)) return 'form';
        if (/\/reports$/.test(path)) return 'cards';
        if (/\/(contributions|overdue|receipts)$/.test(path)) return 'statsTable';
        return 'table';
    }

    function publicShape(path) {
        if (/\/privacy$/.test(path)) return 'privacy';
        if (/\/farmer\/register$/.test(path)) return 'register';
        if (/\/(login|forgot-password)$|\/reset-password\//.test(path)) return 'auth';
        return 'home';
    }

    // Placeholder lines for a short list that is loading (search results, notifications). Takes the words a screen reader hears.
    function list(count, label) {
        return '<div class="skel-list" role="status">' + (label ? '<span class="skel-sr">' + label + '</span>' : '')
            + times(count, function () {
                return '<div class="skel-list-item" aria-hidden="true"><span class="skel-bar skel-circle"></span><div class="skel-stack">' + bar('58%') + bar('82%', 10) + '</div></div>';
            }) + '</div>';
    }

    // Placeholder rows for a table whose filter or page changed, so the filters stay in view.
    function tableRows(columns, rows) {
        return times(rows, function () {
            return '<tr class="skel-tr" aria-hidden="true"><td colspan="' + columns + '">' + row() + '</td></tr>';
        });
    }

    function removeCover() {
        var cover = document.getElementById('skelCover');
        if (cover) cover.remove();
    }

    function cover(shape) {
        removeCover();
        document.body.insertAdjacentHTML('beforeend', '<div class="skel-page" id="skelCover">' + html(shape) + '</div>');
    }

    function finishBoot() {
        clearTimeout(bootFailsafe);
        document.documentElement.classList.remove('skel-booting');
        var boot = document.getElementById('skelBoot');
        if (boot) boot.remove();
        removeCover();
    }

    // A link that leaves this page for another one: show the destination's skeleton while the browser fetches it.
    function coverOnLeave(e) {
        var link = e.target.closest && e.target.closest('a[href]');
        if (!link || e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        if (link.target === '_blank' || link.hasAttribute('download')) return;
        var to = new URL(link.href, window.location.href);
        if (to.origin !== window.location.origin || to.pathname === window.location.pathname) return;
        cover(publicShape(to.pathname));
        setTimeout(removeCover, LEAVE_FAILSAFE_MS);
    }

    // Called from a script tag at the start of the page. navigate.js re-runs the staff page's copy after a swap, hence "booted".
    function boot(shape) {
        if (booted) return;
        booted = true;
        var at = document.currentScript;
        if (shape) {
            at.insertAdjacentHTML('beforebegin', '<div class="skel-page" id="skelCover">' + html(shape) + '</div>');
            document.addEventListener('click', coverOnLeave);
        } else {
            document.documentElement.classList.add('skel-booting');
            at.insertAdjacentHTML('beforebegin', '<div id="skelBoot">' + html(staffShape(window.location.pathname)) + '</div>');
        }
        window.addEventListener('load', finishBoot);
        // Coming back with the Back button can restore a page that was still covered.
        window.addEventListener('pageshow', finishBoot);
        bootFailsafe = setTimeout(finishBoot, LOAD_FAILSAFE_MS);
    }

    return { boot: boot, html: html, list: list, tableRows: tableRows, staffShape: staffShape };
})();
