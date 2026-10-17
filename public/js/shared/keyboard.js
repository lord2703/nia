// Loaded by layouts/admin.blade.php, layouts/collector.blade.php and public/index.blade.php.
// Keyboard support for parts of the pages that were built for the mouse.
(function () {
    function isShown(el) {
        var style = window.getComputedStyle(el);
        return style.display !== 'none' && style.visibility !== 'hidden';
    }

    document.addEventListener('keydown', function (e) {
        var el = e.target;

        // Enter/Space on a clickable <div>/<span> marked role="button" or role="link" (dashboard cards,
        // notification bell, search results) works like a click, as it does on a real button.
        if ((e.key === 'Enter' || e.key === ' ') && el.matches && el.matches('[role="button"], [role="link"]')
            && el.tagName !== 'BUTTON' && el.tagName !== 'A' && el.tagName !== 'INPUT') {
            e.preventDefault();
            el.click();
            return;
        }

        // Escape closes the open pop-up. Clicking the dark overlay itself is how each page closes its
        // .modal-overlay, so the same click is sent here; [data-esc-close] names a close function instead.
        if (e.key === 'Escape') {
            var overlays = Array.prototype.filter.call(document.querySelectorAll('.modal-overlay'), isShown);
            if (overlays.length) {
                overlays[overlays.length - 1].click();
                return;
            }
            var custom = Array.prototype.filter.call(document.querySelectorAll('[data-esc-close]'), isShown);
            if (custom.length && typeof window[custom[0].dataset.escClose] === 'function') {
                window[custom[0].dataset.escClose]();
            }
        }
    });
})();
