// public/js/collector/navigate.js
// FIX: Removed reinjectStyles() entirely — all CSS is now loaded upfront
// in the layout. This file only handles content-swapping + history.

(function () {

    var CONTENT_SEL = '.page-body';   // FIX: target only the inner page body,
                                       // NOT .main-content (which holds the top-bar too)
    var NAV_SEL     = '.sidebar-nav .nav-item';

    var bar = null;

    // ── Progress bar ────────────────────────────────────────────
    function showBar() {
        if (bar) removeBar();
        bar = document.createElement('div');
        bar.style.cssText = [
            'position:fixed','top:0','left:0','height:3px','width:0%',
            'background:linear-gradient(90deg,#22c55e,#40c4ff)','z-index:99999',
            'transition:width 0.25s ease','border-radius:0 2px 2px 0','pointer-events:none',
        ].join(';');
        document.body.appendChild(bar);
        requestAnimationFrame(function () { bar.style.width = '60%'; });
    }

    function finishBar() {
        if (!bar) return;
        bar.style.transition = 'width 0.15s ease, opacity 0.3s ease';
        bar.style.width = '100%';
        setTimeout(removeBar, 400);
    }

    function removeBar() {
        if (bar && bar.parentNode) bar.parentNode.removeChild(bar);
        bar = null;
    }

    // ── Re-run inline <script> tags in swapped content ──────────
    function rerunScripts(container) {
        container.querySelectorAll('script').forEach(function (old) {
            var fresh = document.createElement('script');
            Array.from(old.attributes).forEach(function (attr) {
                fresh.setAttribute(attr.name, attr.value);
            });
            fresh.textContent = old.textContent;
            old.parentNode.replaceChild(fresh, old);
        });
    }

    // ── Update page title + top-bar heading ─────────────────────
    function updatePageTitle(doc) {
        var newTitle = doc.querySelector('title');
        if (newTitle) document.title = newTitle.textContent;

        // Update the top-bar page title text
        var newH1 = doc.querySelector('.top-bar .page-title');
        var curH1 = document.querySelector('.top-bar .page-title');
        if (newH1 && curH1) curH1.textContent = newH1.textContent;
    }

    // ── Highlight the correct sidebar nav item ───────────────────
    function updateActiveNav(url) {
        var path = url.split('?')[0];
        document.querySelectorAll(NAV_SEL).forEach(function (link) {
            var href = (link.getAttribute('href') || '').split('?')[0];
            link.classList.toggle('active', href !== '' && path.startsWith(href));
        });
    }

    // ── Inject page-specific inline <style> blocks from new doc ─
    // (Only inline <style> tags from @yield('styles') — NOT <link> tags,
    //  since all <link> CSS is already loaded in the layout's <head>)
    function reinjectInlineStyles(newDoc) {
        // Remove previously injected inline styles
        document.head.querySelectorAll('style[data-ajax-style]').forEach(function (el) {
            el.parentNode.removeChild(el);
        });

        // Re-add inline <style> blocks from the new page's <head>
        newDoc.querySelectorAll('head style').forEach(function (s) {
            var clone = s.cloneNode(true);
            clone.setAttribute('data-ajax-style', '1');
            document.head.appendChild(clone);
        });
    }

    // ── Main navigate function ───────────────────────────────────
    window.navigate = function navigate(url, addToHistory) {
        showBar();

        var content = document.querySelector(CONTENT_SEL);
        if (content) content.style.pointerEvents = 'none';

        fetch(url, {
            headers     : { 'X-Requested-With': 'XMLHttpRequest' },
            credentials : 'same-origin',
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

            // FIX: grab .page-body from fetched doc, not .main-content
            var newBody = doc.querySelector(CONTENT_SEL);
            var curBody = document.querySelector(CONTENT_SEL);

            if (!newBody || !curBody) {
                // Fallback: full page reload if structure doesn't match
                window.location.href = url;
                return;
            }

            // Fade out
            curBody.style.transition = 'opacity 0.12s ease';
            curBody.style.opacity    = '0';

            setTimeout(function () {
                // 1. Inject any inline <style> blocks from the new page
                reinjectInlineStyles(doc);

                // 2. Swap page content
                curBody.innerHTML = newBody.innerHTML;
                curBody.style.pointerEvents = '';

                // 3. Update title + breadcrumb
                updatePageTitle(doc);

                // 4. Update sidebar active state
                updateActiveNav(url);

                // 5. Push browser history
                if (addToHistory) {
                    window.history.pushState({ url: url }, '', url);
                }

                // 6. Re-run any inline scripts in the new content
                rerunScripts(curBody);

                // 7. Re-init notifications (bell gets cloned on each swap)
                if (typeof initAdminNotifications === 'function') {
                    initAdminNotifications();
                }

                // 8. Scroll to top
                window.scrollTo(0, 0);

                // 9. Fade in
                curBody.style.opacity = '1';
                finishBar();

            }, 120);
        })
        .catch(function (err) {
            console.warn('Navigation error:', err.message);
            removeBar();
            if (content) content.style.pointerEvents = '';
            window.location.href = url;
        });
    };

    // ── Browser back/forward ─────────────────────────────────────
    window.addEventListener('popstate', function (e) {
        var url = (e.state && e.state.url) ? e.state.url : window.location.href;
        window.navigate(url, false);
    });

    window.history.replaceState(
        { url: window.location.href }, '', window.location.href
    );

    // ── Intercept sidebar nav clicks ─────────────────────────────
    document.addEventListener('click', function (e) {
        var link = e.target.closest(NAV_SEL);
        if (!link) return;

        var href = link.getAttribute('href');
        if (!href) return;
        if (href.includes('/logout')) return;                                       // let logout do full redirect
        if (href.startsWith('http') && !href.startsWith(window.location.origin)) return; // external link
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;              // browser shortcuts

        // Don't re-navigate to the exact same page with no query change
        var currentPath = window.location.pathname;
        var targetPath  = href.split('?')[0];
        if (currentPath === targetPath && !href.includes('?')) return;

        e.preventDefault();
        window.navigate(href, true);
    });

})();