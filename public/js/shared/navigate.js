// Page switching without a browser reload, for every link to another staff page and every staff form in both layouts.
// <body data-nav-target> names the element that gets replaced (".page-body"); the sidebar and topbar stay in place.
// A skeleton (shared/skeleton.js) shows until the new page and its stylesheets are ready.
// Forms post as usual and the page they redirect to is swapped in. A form with data-full-submit does a normal browser
// submit, and so does one that opens a new tab.
// After each swap a "page:loaded" event is dispatched; the page scripts listen for it to re-initialise.
(function () {

    var CONTENT_SEL = document.body.dataset.navTarget || '.page-body';
    var NAV_SEL = '.sidebar-nav .nav-item';
    // Long enough to read as a loading state instead of a flicker on a fast server.
    var MIN_SKELETON_MS = 250;
    var CSS_TIMEOUT_MS = 3000;
    // Files and popups, not pages.
    var NOT_A_PAGE = /\/(export|template)$|\/backup\/|\/ajax\//;
    var AREA_PATH = new URL(document.body.dataset.baseUrl || '/', window.location.origin).pathname.replace(/\/$/, '')
        + '/' + document.body.dataset.role + '/';

    var inFlight = null;
    // What is on screen. During Back/Forward the address bar has already moved on.
    var shown = new URL(window.location.href);

    function wait(ms) {
        return new Promise(function (resolve) { setTimeout(resolve, ms); });
    }

    // ── Page stylesheets ──
    // Admin pages link their own stylesheet inside the content. They are kept in <head> instead, and the new page's
    // is loaded before the swap, so a page never shows unstyled.
    function hrefOf(link) {
        return new URL(link.getAttribute('href'), window.location.href).href;
    }

    function inHead(href) {
        return Array.from(document.head.querySelectorAll('link[rel="stylesheet"]')).some(function (l) { return hrefOf(l) === href; });
    }

    function addPageStyle(href) {
        return new Promise(function (resolve) {
            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = href;
            link.dataset.pageCss = '1';
            link.onload = link.onerror = resolve;
            setTimeout(resolve, CSS_TIMEOUT_MS);
            document.head.appendChild(link);
        });
    }

    // Takes the stylesheet links out of the new content and loads them. Resolves with their addresses.
    function loadPageStyles(fresh) {
        var hrefs = [];
        fresh.querySelectorAll('link[rel="stylesheet"]').forEach(function (link) {
            hrefs.push(hrefOf(link));
            link.remove();
        });
        return Promise.all(hrefs.filter(function (h) { return !inHead(h); }).map(addPageStyle))
            .then(function () { return hrefs; });
    }

    function dropOtherPageStyles(keep) {
        document.head.querySelectorAll('link[data-page-css]').forEach(function (link) {
            if (keep.indexOf(hrefOf(link)) === -1) link.remove();
        });
    }

    // True when the portal was updated after this tab loaded: a stylesheet or script of the new page has another ?v=.
    function assetsChanged(doc) {
        var SEL = 'link[rel="stylesheet"][href], script[src]';
        function address(el) {
            return new URL(el.getAttribute('href') || el.getAttribute('src'), window.location.href);
        }
        var loaded = {};
        document.querySelectorAll(SEL).forEach(function (el) { loaded[address(el).pathname] = address(el).search; });
        return Array.from(doc.querySelectorAll(SEL)).some(function (el) {
            var a = address(el);
            return a.pathname in loaded && loaded[a.pathname] !== a.search;
        });
    }

    // ── Skeleton ──
    function pageTitle() {
        return document.querySelector('.top-bar .page-title');
    }

    // The click answers at once: the tab lights up now; the new page confirms it (updateSidebar).
    function highlightTab(target) {
        var best = null;
        document.querySelectorAll(NAV_SEL).forEach(function (link) {
            var path = new URL(link.href, window.location.href).pathname;
            if (target.pathname.indexOf(path) === 0 && (!best || path.length > best.path.length)) best = { link: link, path: path };
        });
        if (!best) return;
        document.querySelectorAll(NAV_SEL).forEach(function (link) {
            link.classList.toggle('active', link === best.link);
        });
    }

    function clearSkeleton(content) {
        content.classList.remove('skel-loading');
        content.removeAttribute('aria-busy');
        var title = pageTitle();
        if (title) title.classList.remove('skel-title');
        content.querySelectorAll(':scope > .skel').forEach(function (s) { s.remove(); });
    }

    function visibleTable(content) {
        return Array.from(content.querySelectorAll('table')).find(function (t) {
            return t.offsetParent !== null && t.tBodies.length;
        });
    }

    // The same page with a new filter or page number: only the table's rows. Anything else: the page's skeleton.
    function showSkeleton(content, target) {
        clearSkeleton(content);
        content.setAttribute('aria-busy', 'true');

        var table = target.pathname === shown.pathname && target.search !== shown.search ? visibleTable(content) : null;
        if (table) {
            var rows = Math.min(Math.max(table.tBodies[0].rows.length, 3), 8);
            table.tBodies[0].innerHTML = Skeleton.tableRows(table.querySelectorAll('thead th').length || 1, rows);
            return;
        }
        content.classList.add('skel-loading');
        content.insertAdjacentHTML('afterbegin', Skeleton.html(Skeleton.staffShape(target.pathname)));
        if (target.pathname !== shown.pathname) {
            highlightTab(target);
            var title = pageTitle();
            if (title) title.classList.add('skel-title');
        }
    }

    // ── Swap ──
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

    // The highlighted tab and the count badges come from the new page.
    function updateSidebar(doc) {
        var fresh = doc.querySelectorAll(NAV_SEL);
        document.querySelectorAll(NAV_SEL).forEach(function (link, i) {
            if (!fresh[i]) return;
            link.className = fresh[i].className;
            if (link.innerHTML !== fresh[i].innerHTML) link.innerHTML = fresh[i].innerHTML;
        });
    }

    // A saved profile changes the name in the header; the security token can change too.
    function updateHeader(doc) {
        ['.sidebar-user-avatar', '.sidebar-user-name', '.sidebar-user-role', '.topbar-user-name'].forEach(function (sel) {
            var fresh = doc.querySelector(sel);
            var current = document.querySelector(sel);
            if (fresh && current) current.textContent = fresh.textContent;
        });

        var token = doc.querySelector('meta[name="csrf-token"]');
        if (!token) return;
        document.querySelector('meta[name="csrf-token"]').setAttribute('content', token.content);
        var logoutToken = document.querySelector('#logoutForm input[name="_token"]');
        if (logoutToken) logoutToken.value = token.content;
    }

    function rememberScroll() {
        window.history.replaceState(Object.assign({}, window.history.state, { scrollY: window.scrollY }), '', window.location.href);
    }

    function placeView(target, samePath, focusId, scrollY) {
        var anchor = target.hash ? document.getElementById(target.hash.slice(1)) : null;
        if (anchor) anchor.scrollIntoView();
        else if (scrollY !== undefined) window.scrollTo(0, scrollY);
        else if (!samePath) window.scrollTo(0, 0);

        var focus = focusId ? document.getElementById(focusId) : null;
        if (focus) {
            focus.focus({ preventScroll: true });
            if (focus.setSelectionRange && focus.type === 'text') focus.setSelectionRange(focus.value.length, focus.value.length);
        } else if (!samePath) {
            // Keyboard and screen reader users continue from the new page.
            var main = document.querySelector('main');
            if (main) main.focus({ preventScroll: true });
        }
    }

    function swapIn(content, fresh, doc, target, opts) {
        // After a save the page starts again from the top, where its message is.
        var samePath = !opts.saved && target.pathname === shown.pathname;
        var active = document.activeElement;
        var focusId = samePath && active && content.contains(active) ? active.id : '';

        clearSkeleton(content);
        content.innerHTML = fresh.innerHTML;
        shown = target;

        updatePageTitle(doc);
        updateSidebar(doc);
        updateHeader(doc);
        if (opts.addToHistory && target.href !== window.location.href) {
            window.history.pushState({ url: target.href }, '', target.href);
        }

        try {
            rerunScripts(content);
        } catch (e) {
            console.warn('rerunScripts failed:', e);
        }

        placeView(target, samePath, focusId, opts.saved ? 0 : opts.scrollY);

        content.classList.remove('skel-enter');
        void content.offsetWidth;
        content.classList.add('skel-enter');

        document.dispatchEvent(new CustomEvent('page:loaded', { detail: { url: target.href } }));
    }

    // Resolves to false if the HTML isn't a page of this layout.
    function showPage(html, target, content, request, ready, opts) {
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var fresh = doc.querySelector(CONTENT_SEL);
        if (!fresh) return Promise.resolve(false);

        // The old styles would garble the new page, so the browser loads it in full. Not after a save: its message
        // may only be in this response.
        if (!opts.saved && assetsChanged(doc)) {
            window.location.href = target.href;
            return Promise.resolve(true);
        }

        return Promise.all([loadPageStyles(fresh), ready]).then(function (done) {
            if (request !== inFlight) return true;
            inFlight = null;
            swapIn(content, fresh, doc, target, opts);
            dropOtherPageStyles(done[0]);
            return true;
        });
    }

    // Drop-downs in the topbar stop their own clicks from reaching the document; this closes them too.
    function closeMenus() {
        document.body.click();
        var sidebar = document.getElementById('sidebar');
        if (sidebar) sidebar.classList.remove('active');
    }

    window.navigate = function navigate(url, addToHistory, scrollY) {
        var target = new URL(url, window.location.href);
        var content = document.querySelector(CONTENT_SEL);
        if (!content) {
            window.location.href = target.href;
            return;
        }

        if (inFlight) inFlight.abort();
        var request = inFlight = new AbortController();

        if (addToHistory) rememberScroll();
        closeMenus();
        showSkeleton(content, target);

        var started = wait(MIN_SKELETON_MS);

        fetch(target.href, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: request.signal,
        })
            .then(function (res) {
                // A redirect means the session expired or the role changed; a file is not a page. Let the browser take those.
                if (res.redirected) {
                    window.location.href = res.url;
                    return null;
                }
                if (!res.ok) throw new Error('HTTP ' + res.status);
                if ((res.headers.get('Content-Type') || '').indexOf('text/html') === -1) throw new Error('Not a page');
                return res.text();
            })
            .then(function (html) {
                if (!html) return null;
                return showPage(html, target, content, request, started, { addToHistory: addToHistory, scrollY: scrollY })
                    .then(function (shownOk) {
                        if (!shownOk) throw new Error('No page content');
                    });
            })
            .catch(function (err) {
                if (err.name === 'AbortError' || request !== inFlight) return;
                console.warn('Navigation error:', err.message);
                window.location.href = target.href;
            });
    };

    // ── Saving forms ──
    function unlockForm(form, button) {
        delete form.dataset.submitting;
        if (button) {
            // submit-once.js disables the button a moment after the submit.
            setTimeout(function () { button.disabled = false; }, 0);
        }
    }

    function saveForm(form, button) {
        var content = document.querySelector(CONTENT_SEL);

        var data = new FormData(form);
        if (button && button.name) data.append(button.name, button.value);

        if (inFlight) inFlight.abort();
        var request = inFlight = new AbortController();

        // No X-Requested-With here: to the server this is the same request as a normal submit.
        fetch(form.getAttribute('action'), {
            method: 'POST',
            body: data,
            credentials: 'same-origin',
            signal: request.signal,
        })
            .then(function (res) {
                // The security token expired with the session: a fresh page, or the login page.
                if (res.status === 419) {
                    window.location.reload();
                    return null;
                }
                if (!res.ok) throw new Error('HTTP ' + res.status);

                var landed = new URL(res.url);
                var isPage = (res.headers.get('Content-Type') || '').indexOf('text/html') !== -1;
                // Signed out, or sent to the other role's pages.
                if (!isPage || !isAreaPage(landed)) {
                    window.location.href = res.url;
                    return null;
                }
                return res.text().then(function (html) {
                    return showPage(html, landed, content, request, null, { addToHistory: true, saved: true });
                }).then(function (shownOk) {
                    if (!shownOk) window.location.href = res.url;
                });
            })
            .catch(function (err) {
                if (err.name === 'AbortError' || request !== inFlight) return;
                inFlight = null;
                console.warn('Save error:', err.message);
                unlockForm(form, button);
                alert('This could not be saved. Please check your connection and try again.');
            });
    }

    function isSaveForm(form) {
        if ((form.getAttribute('method') || '').toLowerCase() !== 'post') return false;
        if (form.getAttribute('target') || form.hasAttribute('data-full-submit')) return false;
        return isAreaPage(new URL(form.getAttribute('action') || window.location.href, window.location.href));
    }

    // Bubble phase: confirm() prompts and page scripts have had their say, and submit-once.js has locked the form.
    document.addEventListener('submit', function (e) {
        if (e.defaultPrevented || !isSaveForm(e.target)) return;
        e.preventDefault();
        saveForm(e.target, e.submitter);
    });

    window.addEventListener('popstate', function (e) {
        // Step 1/step 2 of a registration form on the page now (shared/register-form.js handles those).
        if (e.state && e.state.regForm && document.getElementById(e.state.regForm)) return;
        var url = (e.state && e.state.url) ? e.state.url : window.location.href;
        window.navigate(url, false, e.state ? e.state.scrollY : undefined);
    });

    if ('scrollRestoration' in window.history) window.history.scrollRestoration = 'manual';
    window.history.replaceState({ url: window.location.href }, '', window.location.href);

    // The first page's own stylesheets, so they stay available while the first switch loads the next page's.
    document.querySelectorAll(CONTENT_SEL + ' link[rel="stylesheet"]').forEach(function (link) {
        addPageStyle(hrefOf(link));
    });

    function isAreaPage(url) {
        return url.origin === window.location.origin && url.pathname.indexOf(AREA_PATH) === 0;
    }

    function isPageLink(link) {
        if (link.target && link.target !== '_self') return false;
        if (link.hasAttribute('download') || link.hasAttribute('data-logout') || link.hasAttribute('onclick')) return false;
        if ((link.getAttribute('href') || '').charAt(0) === '#') return false;

        var to = new URL(link.href, window.location.href);
        return isAreaPage(to) && !NOT_A_PAGE.test(to.pathname);
    }

    // Capture phase: the topbar drop-downs stop their clicks from bubbling up to the document.
    document.addEventListener('click', function (e) {
        if (e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;

        var link = e.target.closest && e.target.closest('a[href]');
        if (!link || !isPageLink(link)) return;

        e.preventDefault();
        window.navigate(link.href, true);
    }, true);

})();
