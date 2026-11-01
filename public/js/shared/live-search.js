// Search-as-you-type for lists the server sends a page at a time, so it looks through every page and not only the
// rows on screen. Fields marked data-live-search="param" set that query parameter; only the [data-live-results] parts
// of the page are replaced, so the field keeps its focus and whatever is still being typed.
var LiveSearch = (function () {
    var DELAY_MS = 250;
    var timer = null;
    var request = null;

    function cancel() {
        clearTimeout(timer);
        if (request) request.abort();
        request = null;
    }

    function setBusy(busy) {
        document.querySelectorAll('[data-live-results]').forEach(function (el) {
            el.setAttribute('aria-busy', busy ? 'true' : 'false');
        });
    }

    function swap(html, url) {
        var current = document.querySelectorAll('[data-live-results]');
        var next = new DOMParser().parseFromString(html, 'text/html').querySelectorAll('[data-live-results]');
        if (!current.length) return;
        // Not the list this page expected, so let the browser show whatever the server sent.
        if (current.length !== next.length) {
            window.location.href = url.href;
            return;
        }
        current.forEach(function (el, i) { el.replaceWith(document.importNode(next[i], true)); });
        // navigate.js reads the entry's url on Back and Forward, so it has to follow the address.
        history.replaceState(Object.assign({}, history.state, { url: url.href }), '', url.href);
    }

    function load() {
        cancel();
        var fields = document.querySelectorAll('[data-live-search]');
        if (!fields.length) return;

        var url = new URL(window.location.href);
        fields.forEach(function (el) {
            var value = el.value.trim();
            if (value) url.searchParams.set(el.dataset.liveSearch, value);
            else url.searchParams.delete(el.dataset.liveSearch);
        });
        url.searchParams.delete('page');
        url.searchParams.delete('msg');
        if (url.href === window.location.href) {
            setBusy(false);
            return;
        }

        var thisRequest = request = new AbortController();
        setBusy(true);
        fetch(url.href, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
            signal: thisRequest.signal,
        })
            .then(function (res) {
                // A redirect means the session expired or the role changed.
                if (res.redirected) {
                    window.location.href = res.url;
                    return null;
                }
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.text();
            })
            .then(function (html) {
                if (html && thisRequest === request) swap(html, url);
                if (thisRequest === request) setBusy(false);
            })
            .catch(function (err) {
                if (err.name === 'AbortError') return;
                // The list stays as it was; the next letter typed tries again.
                console.warn('Search error:', err.message);
                if (thisRequest === request) setBusy(false);
            });
    }

    document.addEventListener('input', function (e) {
        if (e.isComposing || !e.target.matches || !e.target.matches('[data-live-search]')) return;
        clearTimeout(timer);
        timer = setTimeout(load, DELAY_MS);
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.matches && e.target.matches('[data-live-search]')) {
            e.preventDefault();
            load();
        }
    });

    document.addEventListener('page:loaded', cancel);

    return { load: load };
})();
