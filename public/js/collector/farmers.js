// ============================================================
// FILE: public/js/collector/farmers.js
// ============================================================

function closeModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function openView(f) {
    var fields = [
        ['Farmer ID', f.farmer_id], ['Name', f.name],
        ['Irrigation Area', f.irrigation_area], ['Contact', f.contact],
        ['Email', f.email ?? '—'], ['Farm Size', f.farm_size ? f.farm_size + ' ha' : '—'],
        ['Crop Type', f.crop_type ?? '—'],
        ['Status', '<span class="status-badge ' + (f.status||'').toLowerCase() + '">' + (f.status||'—') + '</span>'],
        ['Total Paid', '₱' + Number(f.total_paid ?? 0).toLocaleString('en-PH', {minimumFractionDigits:2})],
    ];
    var html = '<div style="padding:20px 24px;display:grid;grid-template-columns:1fr 1fr;gap:14px;">';
    fields.forEach(function(pair) {
        html += '<div><span style="font-size:11px;font-weight:700;color:#7f8c8d;display:block;">' + pair[0] + '</span>'
              + '<span>' + (pair[1] ?? '—') + '</span></div>';
    });
    html += '</div>';
    document.getElementById('viewFarmerBody').innerHTML = html;
    document.getElementById('viewFarmerModal').classList.add('active');
}

function toggleEl(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.style.display = (el.style.display === 'none' || el.style.display === '') ? 'flex' : 'none';
}

function applyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    document.querySelectorAll('#farmersTable tbody tr').forEach(function(row) {
        row.style.display = (!search || row.textContent.toUpperCase().includes(search)) ? '' : 'none';
    });
}

document.addEventListener('click', function(e) {
    ['viewFarmerModal', 'registerModal'].forEach(function(id) {
        var m = document.getElementById(id);
        if (m && e.target === m) m.classList.remove('active');
    });
});
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        ['viewFarmerModal', 'registerModal'].forEach(function(id) {
            document.getElementById(id)?.classList.remove('active');
        });
    }
});

// ============================================================
// APPEND these functions to the BOTTOM of public/js/collector/farmers.js
// These were previously inline <script> blocks in farmers.blade.php
// ============================================================

function switchTab(tabId, btn) {
    document.querySelectorAll('.tab-content').forEach(function (t) { t.classList.remove('active'); });
    document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.remove('active'); });
    var tab = document.getElementById(tabId);
    if (tab) tab.classList.add('active');
    if (btn) btn.classList.add('active');
}

function openRegisterModal() {
    var m = document.getElementById('registerModal');
    if (m) m.classList.add('active');
}

function viewFarmer(f) {
    var body = document.getElementById('viewFarmerBody');
    if (!body) return;
    body.innerHTML = [
        '<div style="padding:18px 22px;">',
        '<table style="width:100%;border-collapse:collapse;font-size:13px;">',
        row('Farmer ID',   f.farmer_id),
        row('Name',        f.name),
        row('Area',        f.irrigation_area || '—'),
        row('Contact',     f.contact || '—'),
        row('Status',      f.status || 'Active'),
        row('Total Paid',  '₱' + parseFloat(f.total_paid || 0).toLocaleString('en-PH', {minimumFractionDigits:2})),
        row('Farm Size',   f.farm_size ? f.farm_size + ' ha' : '—'),
        row('Crop Type',   f.crop_type || '—'),
        row('Address',     f.address || '—'),
        '</table></div>'
    ].join('');
    var modal = document.getElementById('viewFarmerModal');
    if (modal) modal.classList.add('active');

    function row(label, val) {
        return '<tr style="border-bottom:1px solid #f0f7f2;">'
            + '<td style="padding:8px 10px;color:#7f8c8d;font-weight:600;white-space:nowrap;">' + label + '</td>'
            + '<td style="padding:8px 10px;color:#1a2e1a;font-weight:500;">' + val + '</td>'
            + '</tr>';
    }
}

function toggleStatus(farmerId, current) {
    var newStatus = current === 'Active' ? 'Inactive' : 'Active';
    if (!confirm('Change status to ' + newStatus + '?')) return;
    var fi = document.getElementById('sf_farmer_id');
    var fs = document.getElementById('sf_status');
    var form = document.getElementById('statusForm');
    if (fi) fi.value = farmerId;
    if (fs) fs.value = newStatus;
    if (form) form.submit();
}

function collFarmerSetFilter(key, val, btn) {
    document.querySelectorAll('#statusFilter .filter-chip').forEach(function (c) { c.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    var url = new URL(window.location.href);
    if (val) url.searchParams.set(key, val);
    else     url.searchParams.delete(key);
    url.searchParams.delete('page');
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

function collFarmersGoPage(page) {
    if (page < 1) return;
    var url = new URL(window.location.href);
    url.searchParams.set('page', page);
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

// Restore active tab from URL on load / after AJAX swap
document.addEventListener('DOMContentLoaded', function () {
    var tab = new URLSearchParams(window.location.search).get('tab');
    if (tab === 'submissions') {
        var btn = document.querySelector('[onclick*="tab-submissions"]');
        if (btn) switchTab('tab-submissions', btn);
    }
});
