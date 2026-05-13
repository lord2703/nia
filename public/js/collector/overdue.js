// ============================================================
// FILE: public/js/collector/overdue.js
// ============================================================

function closeModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function toggleEl(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'flex' : 'none';
}

function applyFilters() {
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

function clearDateFilter() {
    var f = document.getElementById('dateFrom');
    var t = document.getElementById('dateTo');
    if (f) f.value = '';
    if (t) t.value = '';
    applyFilters();
}

document.addEventListener('click', function(e) {
    var m = document.getElementById('markPaidModal');
    if (m && e.target === m) m.classList.remove('active');
});
