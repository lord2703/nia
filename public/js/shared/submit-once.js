// Loaded by layouts/admin.blade.php, layouts/collector.blade.php, public/index.blade.php and public/register.blade.php.
// A double-click on Save/Submit would post the same form twice (two farmers, two payments),
// so once a POST form is on its way any further submit of that form is ignored.
(function () {
    document.addEventListener('submit', function (e) {
        var form = e.target;

        // Skip forms a page script or confirm() cancelled, GET filters, and forms that open a
        // new tab (Reports -> Generate), where this page stays usable.
        if (e.defaultPrevented || (form.method || '').toLowerCase() !== 'post' || form.target) {
            return;
        }

        if (form.dataset.submitting === '1') {
            e.preventDefault();
            return;
        }
        form.dataset.submitting = '1';

        // Disabled after the browser has read the form, so the clicked button's name/value still gets sent.
        var button = e.submitter;
        if (button) {
            setTimeout(function () { button.disabled = true; }, 0);
        }
    });

    // Going Back can restore this page from the browser cache with the form still locked.
    window.addEventListener('pageshow', function (e) {
        if (!e.persisted) return;
        document.querySelectorAll('form[data-submitting="1"]').forEach(function (form) {
            delete form.dataset.submitting;
            form.querySelectorAll('[type="submit"]:disabled').forEach(function (b) { b.disabled = false; });
        });
    });
})();
