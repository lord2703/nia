// public/js/admin/audit.js

var activeModule = 'all';

// ── Toggle helpers ────────────────────────────────────────────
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

// ── Combined filter ───────────────────────────────────────────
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

// ── Checkbox helpers ──────────────────────────────────────────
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

// ── Delete flows ──────────────────────────────────────────────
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

// confirmDelete is assigned from the blade after AUDIT_DELETE_URL is available
function confirmDelete() {
    if (typeof window.confirmDeleteLaravel === 'function') {
        window.confirmDeleteLaravel();
    }
}

// ── Export ────────────────────────────────────────────────────
function exportAudit() {
    if (window.AUDIT_EXPORT_URL) {
        window.open(window.AUDIT_EXPORT_URL, '_blank');
    }
}

// ── Toast ─────────────────────────────────────────────────────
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

// ── Close modal on outside click ──────────────────────────────
document.addEventListener('click', function(e) {
    var modal = document.getElementById('deleteModal');
    if (modal && e.target === modal) closeDeleteModal();
});