// ============================================================
// FILE: public/js/collector/overdue.js
// ============================================================

function overdueCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function overdueToggleEl(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'flex' : 'none';
}

function overdueApplyFilters() {
    var search   = (document.getElementById('searchInput')?.value || '').toUpperCase();
    var dateFrom = document.getElementById('dateFrom')?.value || '';
    var dateTo   = document.getElementById('dateTo')?.value   || '';
    document.querySelectorAll('#overdueTable tbody tr').forEach(function(row) {
        var date = row.dataset.date || '';
        var match = (!search || row.textContent.toUpperCase().includes(search));
        var dm = true;
        if (dateFrom) dm = dm && (date >= dateFrom);
        if (dateTo)   dm = dm && (date <= dateTo);
        row.style.display = (match && dm) ? '' : 'none';
    });
}

function overdueClearDateFilter() {
    var f = document.getElementById('dateFrom');
    var t = document.getElementById('dateTo');
    if (f) f.value = '';
    if (t) t.value = '';
    overdueApplyFilters();
}

document.addEventListener('click', function(e) {
    var m = document.getElementById('markPaidModal');
    if (m && e.target === m) m.classList.remove('active');
});

// ── Area filter (server-side — reloads with ?area= to re-fetch filtered data) ──
function overdueSetArea(area, btn) {
    var url = new URL(window.location.href);
    if (area) url.searchParams.set('area', area);
    else url.searchParams.delete('area');
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

// ── Mark as Paid modal ──────────────────────────────────────────
function overdueOpenMarkPaid(r) {
    document.getElementById('mp_id').value        = r.id;
    document.getElementById('mp_farmer_id').value = r.farmer_id;
    document.getElementById('mp_amount').value    = r.amount;
    document.getElementById('mp_receipt').textContent = r.receipt_no;
    document.getElementById('mp_method').value    = '';
    document.getElementById('markPaidModal')?.classList.add('active');
}

// ── Move to Pending ───────────────────────────────────────────────
function overdueMarkPending(id) {
    if (!confirm('Move this record back to Pending?')) return;
    document.getElementById('pf_id').value = id;
    document.getElementById('pendingForm').submit();
}

// ── Delete ──────────────────────────────────────────────────────
function overdueConfirmDelete(id, receipt) {
    if (!confirm('Delete receipt ' + receipt + '? This cannot be undone.')) return;
    document.getElementById('df_id').value = id;
    document.getElementById('deleteForm').submit();
}