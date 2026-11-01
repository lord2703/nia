// Collector Overdue page (collector/overdue.blade.php). Actions post to Collector\OverdueController.

function overdueCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function overdueToggleEl(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'flex' : 'none';
}

// Search and dates narrow the rows already on the page.
function overdueApplyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    var dateFrom = document.getElementById('dateFrom')?.value || '';
    var dateTo = document.getElementById('dateTo')?.value || '';
    document.querySelectorAll('#overdueTable tbody tr[data-date]').forEach(function (row) {
        var date = row.dataset.date || '';
        var show = (!search || row.textContent.toUpperCase().includes(search))
            && (!dateFrom || date >= dateFrom)
            && (!dateTo || date <= dateTo);
        row.style.display = show ? '' : 'none';
    });
}

function overdueClearDateFilter() {
    ['dateFrom', 'dateTo'].forEach(function (id) {
        var el = document.getElementById(id);
        if (el) el.value = '';
    });
    overdueApplyFilters();
}

// Area chips reload the list with ?area= (filtered on the server).
function overdueSetArea(area) {
    var url = new URL(window.location.href);
    if (area) url.searchParams.set('area', area);
    else url.searchParams.delete('area');
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

function overdueOpenMarkPaid(r) {
    document.getElementById('mp_id').value = r.id;
    document.getElementById('mp_receipt').textContent = r.receipt_no;
    document.getElementById('mp_method').value = r.payment_method || '';
    document.getElementById('markPaidModal')?.classList.add('active');
}

function overdueMarkPending(id) {
    if (!confirm('Move this record back to Pending?')) return;
    document.getElementById('pf_id').value = id;
    document.getElementById('pendingForm').requestSubmit();
}

// Void button: the receipt stays on record marked "Voided" (Collector\OverdueController::void); a reason is required.
function overdueConfirmVoid(id, receipt) {
    var reason = prompt('Void receipt ' + receipt + '?\nIt stays on record but no longer counts. Reason:');
    if (reason === null) return;
    if (!reason.trim()) {
        alert('Please give a reason for voiding this receipt.');
        return;
    }
    document.getElementById('vf_id').value = id;
    document.getElementById('vf_reason').value = reason.trim().slice(0, 500);
    document.getElementById('voidForm').requestSubmit();
}

document.addEventListener('click', function (e) {
    var m = document.getElementById('markPaidModal');
    if (m && e.target === m) m.classList.remove('active');
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') overdueCloseModal('markPaidModal');
});
