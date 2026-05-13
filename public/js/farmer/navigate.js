// ============================================================
// public/js/farmer/navigate.js
// AJAX navigation for the farmer portal — no full page reloads.
// ============================================================
(function () {

    var CONTENT  = '#farmerContent';
    var SNAV     = '#farmerSidebarNav .fsd-item';
    var BNAV     = '#farmerBottomNav .bnav-item';
    var TITLE    = '#farmerPageTitle';
    var BAR      = '#farmerNavBar';

    // ── Progress bar ──────────────────────────────────────────
    function showBar() {
        var b = document.querySelector(BAR);
        if (!b) return;
        b.style.transition = 'none';
        b.style.width      = '0%';
        b.style.opacity    = '1';
        setTimeout(function () {
            b.style.transition = 'width 0.25s ease';
            b.style.width = '60%';
        }, 10);
    }

    function finishBar() {
        var b = document.querySelector(BAR);
        if (!b) return;
        b.style.transition = 'width 0.15s ease, opacity 0.3s ease 0.15s';
        b.style.width   = '100%';
        b.style.opacity = '0';
    }

    // ── Update active state on sidebar + bottom nav ───────────
    function updateNav(url) {
        var path = url.split('?')[0].replace(/\/$/, '');

        document.querySelectorAll(SNAV + ', ' + BNAV).forEach(function (link) {
            var href = (link.getAttribute('href') || '').split('?')[0].replace(/\/$/, '');
            if (!href) return;

            // Dashboard: exact match only
            var isDash = href.endsWith('/dashboard');
            link.classList.toggle('active', isDash ? path === href : (path === href || path.startsWith(href + '/')));
        });
    }

    // ── Update desktop topbar title ───────────────────────────
    function updateTitle(doc) {
        var titleEl = document.querySelector(TITLE);
        if (!titleEl) return;

        var span = doc.querySelector('[data-page-title]');
        if (span) {
            titleEl.textContent = span.dataset.pageTitle;
        } else {
            var t = doc.querySelector('title');
            if (t) titleEl.textContent = t.textContent.replace(' | NIA Farmer Portal', '').trim();
        }

        // Also update <title>
        var docTitle = doc.querySelector('title');
        if (docTitle) document.title = docTitle.textContent;
    }

    // ── Re-inject page-specific <style> blocks ────────────────
    function reinjectStyles(newDoc) {
        document.head.querySelectorAll('style[data-farmer-style]').forEach(function (el) { el.remove(); });
        newDoc.querySelectorAll('head style').forEach(function (s) {
            var clone = s.cloneNode(true);
            clone.setAttribute('data-farmer-style', '1');
            document.head.appendChild(clone);
        });
    }

    // ── Re-run inline <script> tags in swapped content ────────
    function rerunScripts(container) {
        container.querySelectorAll('script').forEach(function (old) {
            var fresh = document.createElement('script');
            Array.from(old.attributes).forEach(function (a) { fresh.setAttribute(a.name, a.value); });
            fresh.textContent = old.textContent;
            old.parentNode.replaceChild(fresh, old);
        });
    }

    // ── Main navigate ─────────────────────────────────────────
    window.farmerNavigate = function (url, addToHistory) {
        if (!url || url.includes('/logout')) { window.location.href = url; return; }

        showBar();

        var content = document.querySelector(CONTENT);
        if (content) { content.style.opacity = '0.4'; content.style.pointerEvents = 'none'; }

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
        .then(function (res) {
            if (res.redirected) { window.location.href = res.url; return null; }
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.text();
        })
        .then(function (html) {
            if (!html) return;

            var parser  = new DOMParser();
            var doc     = parser.parseFromString(html, 'text/html');
            var newBody = doc.querySelector(CONTENT);
            var curBody = document.querySelector(CONTENT);

            if (!newBody || !curBody) { window.location.href = url; return; }

            setTimeout(function () {
                reinjectStyles(doc);
                curBody.innerHTML        = newBody.innerHTML;
                curBody.style.opacity    = '1';
                curBody.style.pointerEvents = '';

                updateTitle(doc);
                updateNav(url);

                if (addToHistory) window.history.pushState({ url: url }, '', url);

                rerunScripts(curBody);
                window.scrollTo(0, 0);
                finishBar();
            }, 80);
        })
        .catch(function () {
            if (content) { content.style.opacity = '1'; content.style.pointerEvents = ''; }
            window.location.href = url;
        });
    };

    // ── Browser back/forward ──────────────────────────────────
    window.addEventListener('popstate', function (e) {
        window.farmerNavigate((e.state && e.state.url) ? e.state.url : window.location.href, false);
    });

    window.history.replaceState({ url: window.location.href }, '', window.location.href);

    // ── Intercept nav clicks ──────────────────────────────────
    document.addEventListener('click', function (e) {
        var link = e.target.closest('.fsd-item, .bnav-item');
        if (!link) return;

        var href = link.getAttribute('href');
        if (!href || href.includes('/logout') || href === '#') return;
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;

        var currentPath = window.location.pathname;
        var targetPath  = href.split('?')[0];
        if (currentPath === targetPath && !href.includes('?')) return;

        e.preventDefault();
        window.farmerNavigate(href, true);
    });

})();