(function () {

    var CONTENT_SEL = '.main-content';
    var NAV_SEL     = '.sidebar-nav .nav-item';

    var bar = null;

    function showBar() {
        if (bar) removeBar();
        bar = document.createElement('div');
        bar.style.cssText = [
            'position:fixed','top:0','left:0','height:3px','width:0%',
            'background:linear-gradient(90deg,#2ecc71,#40c4ff)','z-index:99999',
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

    function reinjectStyles(newDoc) {
        var head = document.head;

        head.querySelectorAll('[data-ajax-css]').forEach(function (el) {
            el.parentNode.removeChild(el);
        });

        newDoc.querySelectorAll('head link[rel="stylesheet"]').forEach(function (newLink) {
            var href = newLink.getAttribute('href');
            if (!href) return;
            var exists = document.querySelector('head link[href="' + href + '"]');
            if (!exists) {
                var clone = newLink.cloneNode(true);
                clone.setAttribute('data-ajax-css', '1');
                head.appendChild(clone);
            }
        });

        newDoc.querySelectorAll('head style').forEach(function (newStyle) {
            if (newStyle.textContent.includes('dark-mode') && newStyle.textContent.length < 200) return;
            var clone = newStyle.cloneNode(true);
            clone.setAttribute('data-ajax-css', '1');
            head.appendChild(clone);
        });
    }

    function updateActiveNav(url) {
        var path = url.split('?')[0];
        document.querySelectorAll(NAV_SEL).forEach(function (link) {
            var href = (link.getAttribute('href') || '').split('?')[0];
            link.classList.toggle('active', href !== '' && path.startsWith(href));
        });
    }

    function updatePageTitle(doc) {
        var newTitle = doc.querySelector('title');
        if (newTitle) document.title = newTitle.textContent;

        var newH1 = doc.querySelector('.top-bar .page-title');
        var curH1 = document.querySelector('.top-bar .page-title');
        if (newH1 && curH1) curH1.textContent = newH1.textContent;
    }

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
            var newMain = doc.querySelector(CONTENT_SEL);
            var curMain = document.querySelector(CONTENT_SEL);

            if (!newMain || !curMain) { window.location.href = url; return; }

            curMain.style.transition = 'opacity 0.12s ease';
            curMain.style.opacity    = '0';

            setTimeout(function () {
                reinjectStyles(doc);

                curMain.innerHTML = newMain.innerHTML;
                curMain.style.pointerEvents = '';

                updatePageTitle(doc);
                updateActiveNav(url);

                var newRole = doc.getElementById('sessionRole');
                var curRole = document.getElementById('sessionRole');
                if (newRole && curRole) curRole.value = newRole.value;

                if (addToHistory) {
                    window.history.pushState({ url: url }, '', url);
                }

                try {
                    rerunScripts(curMain);
                } catch (e) {
                    console.warn('rerunScripts failed:', e);
                }

                try {
                    if (typeof initAdminNotifications === 'function') {
                        initAdminNotifications();
                    }
                } catch (e) {
                    console.warn('initAdminNotifications failed:', e);
                }

                window.scrollTo(0, 0);
                curMain.style.opacity = '1';
                finishBar();

                // Always dispatch page:loaded, even if something above failed —
                // pages like Settings rely on this to re-run their own init logic
                // after an AJAX swap (previously, an error in rerunScripts or
                // initAdminNotifications would silently stop this from ever firing).
                document.dispatchEvent(new CustomEvent('page:loaded', { detail: { url: url } }));

            }, 120);
        })
        .catch(function (err) {
            console.warn('Navigation error:', err.message);
            removeBar();
            if (content) content.style.pointerEvents = '';
            window.location.href = url;
        });
    };

    window.addEventListener('popstate', function (e) {
        var url = (e.state && e.state.url) ? e.state.url : window.location.href;
        window.navigate(url, false);
    });

    window.history.replaceState(
        { url: window.location.href }, '', window.location.href
    );

    document.addEventListener('click', function (e) {
        var link = e.target.closest(NAV_SEL);
        if (!link) return;

        var href = link.getAttribute('href');
        if (!href) return;
        if (href.includes('/logout')) return;
        if (href.startsWith('http') && !href.startsWith(window.location.origin)) return;
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;

        var currentPath = window.location.pathname;
        var targetPath  = href.split('?')[0];
        if (currentPath === targetPath && !href.includes('?')) return;

        e.preventDefault();
        window.navigate(href, true);
    });

})();