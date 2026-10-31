// AJAX page switching for the sidebar links in both layouts.
// <body data-nav-target> names the element that gets replaced: ".main-content" (admin) or ".page-body" (collector).
// After each swap a "page:loaded" event is dispatched; the page scripts listen for it to re-initialise.
(function () {

    var CONTENT_SEL = document.body.dataset.navTarget || '.main-content';
    var NAV_SEL = '.sidebar-nav .nav-item';
    var bar = null;

    function showBar() {
        removeBar();
        bar = document.createElement('div');
        bar.style.cssText = [
            'position:fixed', 'top:0', 'left:0', 'height:3px', 'width:0%',
            'background:linear-gradient(90deg,#2ecc71,#40c4ff)', 'z-index:99999',
            'transition:width 0.25s ease', 'border-radius:0 2px 2px 0', 'pointer-events:none',
        ].join(';');
        document.body.appendChild(bar);
        requestAnimationFrame(function () {
            if (bar) bar.style.width = '60%';
        });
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

    // Scripts inserted through innerHTML don't run, so they are recreated.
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

    function updatePageTitle(doc) {
        var newTitle = doc.querySelector('title');
        if (newTitle) document.title = newTitle.textContent;

        var newH1 = doc.querySelector('.top-bar .page-title');
        var curH1 = document.querySelector('.top-bar .page-title');
        if (newH1 && curH1) curH1.textContent = newH1.textContent;
    }

    function updateActiveNav(url) {
        var path = new URL(url, window.location.origin).pathname;
        document.querySelectorAll(NAV_SEL).forEach(function (link) {
            var href = new URL(link.getAttribute('href') || '', window.location.origin).pathname;
            link.classList.toggle('active', href !== '/' && path.startsWith(href));
        });
    }

    window.navigate = function navigate(url, addToHistory) {
        showBar();

        var content = document.querySelector(CONTENT_SEL);
        if (content) content.style.pointerEvents = 'none';

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
        })
            .then(function (res) {
                // A redirect here means the session expired or the role changed; load the page normally.
                if (res.redirected) {
                    window.location.href = res.url;
                    return null;
                }
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.text();
            })
            .then(function (html) {
                if (!html) return;

                var doc = new DOMParser().parseFromString(html, 'text/html');
                var fresh = doc.querySelector(CONTENT_SEL);
                var current = document.querySelector(CONTENT_SEL);

                if (!fresh || !current) {
                    window.location.href = url;
                    return;
                }

                current.style.transition = 'opacity 0.12s ease';
                current.style.opacity = '0';

                setTimeout(function () {
                    current.innerHTML = fresh.innerHTML;
                    current.style.pointerEvents = '';

                    updatePageTitle(doc);
                    updateActiveNav(url);

                    if (addToHistory) {
                        window.history.pushState({ url: url }, '', url);
                    }

                    try {
                        rerunScripts(current);
                    } catch (e) {
                        console.warn('rerunScripts failed:', e);
                    }

                    window.scrollTo(0, 0);
                    current.style.opacity = '1';
                    finishBar();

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
        // Step 1/step 2 of a registration form on the page now (shared/register-form.js handles those).
        if (e.state && e.state.regForm && document.getElementById(e.state.regForm)) return;
        var url = (e.state && e.state.url) ? e.state.url : window.location.href;
        window.navigate(url, false);
    });

    window.history.replaceState({ url: window.location.href }, '', window.location.href);

    document.addEventListener('click', function (e) {
        var link = e.target.closest(NAV_SEL);
        if (!link) return;

        var href = link.getAttribute('href');
        if (!href || link.hasAttribute('data-logout')) return;
        if (href.startsWith('http') && !href.startsWith(window.location.origin)) return;
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;

        var target = new URL(href, window.location.origin);
        if (target.pathname === window.location.pathname && !target.search) return;

        e.preventDefault();
        window.navigate(href, true);
    });

})();
