var activeModule = 'all';

// ── Page config bridge ──────────────────────────────────────────
// audit_blade.php's delete/export URLs and CSRF token used to be set via
// an inline <script> in @section('scripts'), which lives outside the
// region navigate.js actually swaps on AJAX navigation — so those globals
// were only ever set on a hard page load/refresh, and silently stayed
// undefined (breaking Delete Selected/Delete All) if you reached this
// page via a sidebar click instead. Reading them from a data-* element
// inside @section('content') fixes that, since that element is re-rendered
// on every AJAX swap and we re-read it via the page:loaded event.
function initAuditPageData() {
    var d = document.getElementById('auditPageData');
    if (!d) return; // not on the Audit Trail page (right after navigating elsewhere)
    window.AUDIT_DELETE_URL = d.dataset.deleteUrl;
    window.AUDIT_EXPORT_URL = d.dataset.exportUrl;
    window.CSRF_TOKEN       = d.dataset.csrf;
}
initAuditPageData();
document.addEventListener('page:loaded', initAuditPageData);

function toggleEl(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
}

function setModule(mod, btn) {
    activeModule = mod;
    document.querySelectorAll('.filter-chip').forEach(function(c) { c.classList.remove('active'); });
    btn.classList.add('active');
    applyFilters();
}

function clearDateFilter() {
    document.getElementById('dateFrom').value = '';
    document.getElementById('dateTo').value   = '';
    applyFilters();
}

function applyFilters() {
    var search   = (document.getElementById('searchInput')?.value || '').toUpperCase();
    var dateFrom = document.getElementById('dateFrom')?.value || '';
    var dateTo   = document.getElementById('dateTo')?.value   || '';
    var rows     = document.querySelectorAll('#auditTable tbody tr');
    var visible  = 0;

    rows.forEach(function(row) {
        var rowModule    = row.dataset.module    ?? '';
        var rowTimestamp = row.dataset.timestamp ?? '';
        var rowDate      = rowTimestamp.split(' ')[0];

        var searchMatch = !search || row.textContent.toUpperCase().includes(search);
        var moduleMatch = activeModule === 'all' || rowModule === activeModule;
        var dateMatch   = true;
        if (dateFrom) dateMatch = dateMatch && (rowDate >= dateFrom);
        if (dateTo)   dateMatch = dateMatch && (rowDate <= dateTo);

        var show = searchMatch && moduleMatch && dateMatch;
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    var empty = document.getElementById('emptyState');
    if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
}

function toggleCheckAll(master) {
    document.querySelectorAll('.row-check').forEach(function(cb) {
        var row = cb.closest('tr');
        if (row && row.style.display !== 'none') cb.checked = master.checked;
    });
    updateDeleteSelected();
}

function updateDeleteSelected() {
    var checked = Array.from(document.querySelectorAll('.row-check:checked'));
    var btn     = document.getElementById('btnDeleteSelected');
    var cnt     = document.getElementById('selectedCount');
    if (btn) btn.style.display = checked.length > 0 ? 'inline-flex' : 'none';
    if (cnt) cnt.textContent   = checked.length;
}

function deleteSelected() {
    var ids = Array.from(document.querySelectorAll('.row-check:checked')).map(function(cb) { return cb.value; });
    if (!ids.length) return;
    window._deleteMode = 'selected';
    window._deleteIds  = ids;
    document.getElementById('deleteModalMsg').textContent = 'Delete ' + ids.length + ' selected log(s)?';
    document.getElementById('deleteModal').classList.add('active');
}

function deleteAll() {
    window._deleteMode = 'all';
    window._deleteIds  = null;
    document.getElementById('deleteModalMsg').textContent = 'Delete ALL audit logs? This cannot be undone.';
    document.getElementById('deleteModal').classList.add('active');
}

function closeDeleteModal() {
    document.getElementById('deleteModal').classList.remove('active');
}

function confirmDelete() {
    if (typeof window.confirmDeleteLaravel === 'function') {
        window.confirmDeleteLaravel();
    }
}

function exportAudit() {
    if (window.AUDIT_EXPORT_URL) {
        window.open(window.AUDIT_EXPORT_URL, '_blank');
    }
}

function showAuditToast(msg, type) {
    type = type || 'success';
    var existing = document.querySelector('.audit-toast');
    if (existing) existing.remove();
    var t = document.createElement('div');
    t.className = 'audit-toast';
    t.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;padding:12px 20px;'
        + 'border-radius:8px;font-weight:600;display:flex;align-items:center;gap:8px;color:#fff;'
        + 'background:' + (type === 'success' ? '#27ae60' : '#e74c3c');
    t.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-circle') + '"></i> ' + msg;
    document.body.appendChild(t);
    setTimeout(function() { t.remove(); }, 3500);
}

document.addEventListener('click', function(e) {
    var modal = document.getElementById('deleteModal');
    if (modal && e.target === modal) closeDeleteModal();
});

// ── Pagination + type filtering: scoped partial update ──────────────
// Switching pages or stat-pill filters stays inside the Audit Trail
// module — it shouldn't do a full window.navigate() swap of the entire
// .main-content (search box, filter panel, buttons and all), since that
// visually resets/fades the whole page for what is really just a change
// to the table's contents. Instead we fetch the same URL and splice in
// only the two regions that actually change: #auditStatPills (counts +
// active state) and #auditTableWrap (table + pagination).
function auditPartialUpdate(url) {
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
                var fresh   = doc.getElementById(id);
                var current = document.getElementById(id);
                if (fresh && current) current.replaceWith(fresh);
            });

            window.history.pushState({ url: url.toString() }, '', url.toString());

            // Re-apply any live client-side search/date/module narrowing
            // on top of the freshly-fetched rows.
            activeModule = 'all';
            var searchEl = document.getElementById('searchInput');
            if (searchEl) searchEl.value = '';
            var dateFromEl = document.getElementById('dateFrom');
            if (dateFromEl) dateFromEl.value = '';
            var dateToEl = document.getElementById('dateTo');
            if (dateToEl) dateToEl.value = '';
        })
        .catch(function () {
            // Only fall back to a real navigation on an actual network/server
            // error — never as the normal path.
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
    url.searchParams.set('page', 1); // filtering changes the result set, so start back at page 1
    auditPartialUpdate(url);
}

window.confirmDeleteLaravel = function () {
    var btn = document.getElementById('btnConfirmDelete');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting…';

    var body = new URLSearchParams({
        _token: window.CSRF_TOKEN,
        ids: window._deleteMode === 'all' ? 'all' : (window._deleteIds || []).join(','),
        source: 'all'
    });

    fetch(window.AUDIT_DELETE_URL, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            closeDeleteModal();
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
            if (data.success) {
                showAuditToast(data.message, 'success');
                setTimeout(function () { auditGoPage(1); }, 1000);
            } else {
                showAuditToast(data.message || 'Delete failed.', 'error');
            }
        })
        .catch(function () {
            closeDeleteModal();
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-trash"></i> Delete';
            showAuditToast('Network error.', 'error');
        });
};