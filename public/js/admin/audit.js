// Admin Audit Trail page (resources/views/admin/audit.blade.php).
var activeModule = 'all';

// Delete/export URLs and the CSRF token come from #auditPageData inside the page content,
// so they are re-read after every navigate.js swap.
function initAuditPageData() {
    var d = document.getElementById('auditPageData');
    if (!d) return;
    window.AUDIT_DELETE_URL = d.dataset.deleteUrl;
    window.AUDIT_EXPORT_URL = d.dataset.exportUrl;
    window.CSRF_TOKEN = d.dataset.csrf;
}
initAuditPageData();
document.addEventListener('page:loaded', initAuditPageData);

function auditToggleEl(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
}

function setModule(mod, btn) {
    activeModule = mod;
    document.querySelectorAll('#moduleFilterWrap .filter-chip').forEach(function (c) { c.classList.remove('active'); });
    btn.classList.add('active');
    auditApplyFilters();
}

function auditClearDateFilter() {
    document.getElementById('dateFrom').value = '';
    document.getElementById('dateTo').value = '';
    auditApplyFilters();
}

// Client-side narrowing of the rows on the current page (search, date range, module).
function auditApplyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    var dateFrom = document.getElementById('dateFrom')?.value || '';
    var dateTo = document.getElementById('dateTo')?.value || '';
    var visible = 0;

    document.querySelectorAll('#auditTable tbody tr[data-id]').forEach(function (row) {
        var rowDate = (row.dataset.timestamp || '').split(' ')[0];
        var show = (!search || row.textContent.toUpperCase().includes(search))
            && (activeModule === 'all' || row.dataset.module === activeModule)
            && (!dateFrom || rowDate >= dateFrom)
            && (!dateTo || rowDate <= dateTo);
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    var empty = document.getElementById('emptyState');
    if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
}

function toggleCheckAll(master) {
    document.querySelectorAll('.row-check').forEach(function (cb) {
        var row = cb.closest('tr');
        if (row && row.style.display !== 'none') cb.checked = master.checked;
    });
    updateDeleteSelected();
}

function updateDeleteSelected() {
    var checked = document.querySelectorAll('.row-check:checked');
    var btn = document.getElementById('btnDeleteSelected');
    var cnt = document.getElementById('selectedCount');
    if (btn) btn.style.display = checked.length > 0 ? 'inline-flex' : 'none';
    if (cnt) cnt.textContent = checked.length;
}

function deleteSelected() {
    var ids = Array.from(document.querySelectorAll('.row-check:checked')).map(function (cb) { return cb.value; });
    if (!ids.length) return;
    window._deleteMode = 'selected';
    window._deleteIds = ids;
    document.getElementById('deleteModalMsg').textContent = 'Delete ' + ids.length + ' selected log(s)?';
    document.getElementById('deleteModal').classList.add('active');
}

function deleteAll() {
    window._deleteMode = 'all';
    window._deleteIds = null;
    document.getElementById('deleteModalMsg').textContent = 'Delete ALL audit logs? This cannot be undone.';
    document.getElementById('deleteModal').classList.add('active');
}

function closeDeleteModal() {
    document.getElementById('deleteModal')?.classList.remove('active');
}

function showAuditToast(msg, type) {
    document.querySelector('.audit-toast')?.remove();
    var t = document.createElement('div');
    t.className = 'audit-toast';
    t.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;padding:12px 20px;'
        + 'border-radius:8px;font-weight:600;display:flex;align-items:center;gap:8px;color:#fff;'
        + 'background:' + (type === 'error' ? '#b42a1d' : '#15803d');
    var icon = document.createElement('i');
    icon.className = 'fas fa-' + (type === 'error' ? 'exclamation-circle' : 'check-circle');
    t.appendChild(icon);
    t.appendChild(document.createTextNode(' ' + msg));
    document.body.appendChild(t);
    setTimeout(function () { t.remove(); }, 3500);
}

document.addEventListener('click', function (e) {
    var modal = document.getElementById('deleteModal');
    if (modal && e.target === modal) closeDeleteModal();
});

// ── Pagination and type pills ─────────────────────────────────
// Fetches the page from AuditController::index() and replaces only #auditStatPills and #auditTableWrap.
function auditPartialUpdate(url) {
    var table = document.querySelector('#auditTableWrap table');
    if (table && table.tBodies.length) {
        table.tBodies[0].innerHTML = Skeleton.tableRows(table.querySelectorAll('thead th').length, 5);
    }

    fetch(url.toString(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        credentials: 'same-origin',
    })
        .then(function (res) {
            if (!res.ok) throw new Error('HTTP ' + res.status);
            return res.text();
        })
        .then(function (html) {
            var doc = new DOMParser().parseFromString(html, 'text/html');

            ['auditStatPills', 'auditTableWrap'].forEach(function (id) {
                var fresh = doc.getElementById(id);
                var current = document.getElementById(id);
                if (fresh && current) current.replaceWith(fresh);
            });

            window.history.pushState({ url: url.toString() }, '', url.toString());

            // The client-side search/date/module filters are reset for the new rows.
            activeModule = 'all';
            ['searchInput', 'dateFrom', 'dateTo'].forEach(function (id) {
                var el = document.getElementById(id);
                if (el) el.value = '';
            });
            document.querySelectorAll('#moduleFilterWrap .filter-chip').forEach(function (c, i) {
                c.classList.toggle('active', i === 0);
            });
            updateDeleteSelected();
        })
        .catch(function () {
            window.location.href = url.toString();
        });
}

function auditGoPage(page) {
    if (page < 1) return;
    var url = new URL(window.location.href);
    url.searchParams.set('page', page);
    auditPartialUpdate(url);
}

function auditFilterByType(type) {
    var url = new URL(window.location.href);
    url.searchParams.set('type', type);
    url.searchParams.set('page', 1);
    auditPartialUpdate(url);
}

// "Delete" button in the confirmation modal; posts to AuditController::destroy().
function auditConfirmDelete() {
    var btn = document.getElementById('btnConfirmDelete');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting…';

    var body = new URLSearchParams({
        _token: window.CSRF_TOKEN,
        ids: window._deleteMode === 'all' ? 'all' : (window._deleteIds || []).join(','),
        source: 'all',
    });

    var done = function () {
        closeDeleteModal();
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
    };

    fetch(window.AUDIT_DELETE_URL, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString(),
    })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            done();
            if (data.success) {
                showAuditToast(data.message, 'success');
                setTimeout(function () { auditGoPage(1); }, 1000);
            } else {
                showAuditToast(data.message || 'Delete failed.', 'error');
            }
        })
        .catch(function () {
            done();
            showAuditToast('Network error.', 'error');
        });
}
