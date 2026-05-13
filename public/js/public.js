// ============================================================
// public/js/public.js
// All functions for the public-facing NIA Portal homepage.
// PUBLIC_SEARCH_URL and PUBLIC_FARMER_URL are set inline in
// the blade before this script loads.
// ============================================================

// ── NAVIGATION ────────────────────────────────────────────────

function toggleNav() {
    var nav       = document.getElementById('headerNav');
    var hamburger = document.getElementById('hamburger');
    if (nav)       nav.classList.toggle('open');
    if (hamburger) hamburger.classList.toggle('open');
}

// Close mobile nav when a link is clicked
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.header-nav .nav-link, .header-nav .nav-btn-login').forEach(function (link) {
        link.addEventListener('click', function () {
            document.getElementById('headerNav')?.classList.remove('open');
            document.getElementById('hamburger')?.classList.remove('open');
        });
    });

    // Sticky header shadow
    window.addEventListener('scroll', function () {
        var header = document.getElementById('siteHeader');
        if (header) header.classList.toggle('scrolled', window.scrollY > 10);
    });

    // Close search dropdown on outside click
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.search-box-wrap')) {
            document.getElementById('searchDropdown')?.classList.remove('open');
        }
    });
});

// ── SMOOTH SCROLL ─────────────────────────────────────────────

function smoothScroll(id) {
    var el = document.getElementById(id);
    if (!el) return;
    var offset = 70; // height of sticky header
    var top = el.getBoundingClientRect().top + window.pageYOffset - offset;
    window.scrollTo({ top: top, behavior: 'smooth' });
}

// ── SEARCH ────────────────────────────────────────────────────

function handleSearch(val) {
    var clear = document.getElementById('searchClear');
    var drop  = document.getElementById('searchDropdown');
    if (!drop) return;

    if (clear) clear.style.display = val.length > 0 ? 'flex' : 'none';

    if (val.length < 2) {
        drop.classList.remove('open');
        drop.innerHTML = '';
        return;
    }

    drop.innerHTML = '<div class="srd-loading"><i class="fas fa-spinner fa-spin"></i> Searching...</div>';
    drop.classList.add('open');

    clearTimeout(window._searchTimer);
    window._searchTimer = setTimeout(function () {
        fetch(PUBLIC_SEARCH_URL + '?q=' + encodeURIComponent(val))
            .then(function (r) { return r.json(); })
            .then(renderSearchResults)
            .catch(function () {
                drop.innerHTML = '<div class="srd-empty"><i class="fas fa-exclamation-circle"></i> Error searching. Try again.</div>';
            });
    }, 300);
}

function clearSearch() {
    var input = document.getElementById('farmerSearch');
    var clear = document.getElementById('searchClear');
    var drop  = document.getElementById('searchDropdown');
    if (input) input.value = '';
    if (clear) clear.style.display = 'none';
    if (drop)  { drop.classList.remove('open'); drop.innerHTML = ''; }
}

function renderSearchResults(results) {
    var drop = document.getElementById('searchDropdown');
    if (!drop) return;

    if (!results || results.length === 0) {
        drop.innerHTML = '<div class="srd-empty"><i class="fas fa-search"></i> No farmers found. Try a different name or ID.</div>';
        drop.classList.add('open');
        return;
    }

    var html = '';
    results.forEach(function (f) {
        var initials = (f.name || 'F').split(' ').map(function (w) { return w[0]; }).join('').substring(0, 2).toUpperCase();
        var statusClass = f.payment_status === 'Paid' ? 'paid' : (f.payment_status === 'Overdue' ? 'overdue' : 'pending');
        html += '<div class="srd-item" onclick="loadFarmerDetail(\'' + esc(f.farmer_id) + '\')">'
            + '<div class="srd-avatar">' + esc(initials) + '</div>'
            + '<div>'
            +   '<div class="srd-name">' + esc(f.name) + '</div>'
            +   '<div class="srd-meta">' + esc(f.farmer_id) + ' · ' + esc(f.irrigation_area || '—') + '</div>'
            + '</div>'
            + '<span class="srd-badge ' + statusClass + '">' + esc(f.payment_status || 'Unknown') + '</span>'
            + '</div>';
    });

    drop.innerHTML = html;
    drop.classList.add('open');
}

// ── FARMER DETAIL ─────────────────────────────────────────────

function loadFarmerDetail(farmerId) {
    window.currentFarmerId = farmerId;

    var drop  = document.getElementById('searchDropdown');
    var panel = document.getElementById('farmerDetailPanel');
    var load  = document.getElementById('fdpLoading');
    var cont  = document.getElementById('fdpContent');

    if (drop)  drop.classList.remove('open');
    if (!panel || !load || !cont) return;

    panel.style.display = 'block';
    load.style.display  = 'block';
    cont.style.display  = 'none';

    setTimeout(function () { smoothScroll('farmerDetailPanel'); }, 100);

    fetch(PUBLIC_FARMER_URL + '?id=' + encodeURIComponent(farmerId))
        .then(function (r) { return r.json(); })
        .then(function (data) {
            load.style.display = 'none';
            if (data.error) {
                cont.style.display = 'block';
                cont.innerHTML = '<div class="no-records-msg"><i class="fas fa-exclamation-circle"></i> ' + esc(data.error) + '</div>';
                return;
            }
            window.activeContributions = data.contributions || [];
            renderFarmerDetail(data);
            cont.style.display = 'block';
        })
        .catch(function () {
            load.style.display = 'none';
            cont.style.display = 'block';
            cont.innerHTML = '<div class="no-records-msg"><i class="fas fa-wifi"></i> Failed to load farmer data. Check your connection.</div>';
        });
}

function renderFarmerDetail(data) {
    var cont = document.getElementById('fdpContent');
    if (!cont) return;

    var f = data.farmer || {};
    var contributions = data.contributions || [];
    var summary = data.summary || {};

    // Status color
    var statusColor = { Paid: '#16a34a', Pending: '#d97706', Overdue: '#dc2626' };
    var latestStatus = summary.latest_status || 'Unknown';
    var sColor = statusColor[latestStatus] || '#6b7280';

    // Build profile header
    var initials = (f.name || 'F').split(' ').map(function (w) { return w[0]; }).join('').substring(0, 2).toUpperCase();

    var html = '<div class="fdp-header">'
        + '<div class="fdp-avatar">' + esc(initials) + '</div>'
        + '<div class="fdp-header-info">'
        +   '<h3>' + esc(f.name || '—') + '</h3>'
        +   '<div class="fdp-meta">'
        +     '<span><i class="fas fa-id-card"></i> ' + esc(f.farmer_id || '—') + '</span>'
        +     '<span><i class="fas fa-map-marker-alt"></i> ' + esc(f.irrigation_area || '—') + '</span>'
        +   '</div>'
        + '</div>'
        + '<span class="fdp-status-badge" style="background:' + sColor + '20;color:' + sColor + ';border:1px solid ' + sColor + '40;">'
        +   latestStatus
        + '</span>'
        + '</div>';

    // Summary stats
    html += '<div class="fdp-stats">'
        + fdpStat('fas fa-coins',         '&#8369;' + fmtNum(summary.total_paid || 0),   'Total Paid',    '#16a34a')
        + fdpStat('fas fa-file-invoice',  summary.total_records || 0,                    'Total Records', '#2563eb')
        + fdpStat('fas fa-hourglass-half',summary.pending_count || 0,                    'Pending',       '#d97706')
        + fdpStat('fas fa-exclamation-circle', summary.overdue_count || 0,               'Overdue',       '#dc2626')
        + '</div>';

    // Contributions table
    html += '<div class="fdp-table-wrap">'
        + '<div class="fdp-table-head"><h4><i class="fas fa-list"></i> Payment History</h4></div>'
        + '<div class="fdp-table-scroll">';

    if (contributions.length === 0) {
        html += '<div class="no-records-msg"><i class="fas fa-inbox"></i> No payment records found.</div>';
    } else {
        html += '<table class="fdp-table">'
            + '<thead><tr><th>Receipt #</th><th>Date</th><th>Season</th><th>Amount</th><th>Status</th><th>Method</th></tr></thead>'
            + '<tbody>';
        contributions.forEach(function (c) {
            var sc = { Paid: 'paid', Pending: 'pending', Overdue: 'overdue' }[c.status] || 'pending';
            html += '<tr>'
                + '<td><strong>' + esc(c.receipt_no) + '</strong></td>'
                + '<td>' + esc(c.contribution_date) + '</td>'
                + '<td>' + esc(c.cropping_season || '—') + '</td>'
                + '<td style="color:#16a34a;font-weight:700;">&#8369;' + fmtNum(c.amount) + '</td>'
                + '<td><span class="fdp-badge ' + sc + '">' + esc(c.status) + '</span></td>'
                + '<td>' + esc(c.payment_method || '—') + '</td>'
                + '<td><button class="fdp-receipt-btn" onclick="openPublicReceipt(' + JSON.stringify(c).replace(/"/g, '&quot;') + ')"><i class="fas fa-receipt"></i></button></td>'
                + '</tr>';
        });
        html += '</tbody></table>';
    }

    html += '</div></div>';

    cont.innerHTML = html;
}

function fdpStat(icon, val, label, color) {
    return '<div class="fdp-stat-card">'
        + '<div class="fdp-stat-icon" style="color:' + color + ';background:' + color + '18;">'
        +   '<i class="' + icon + '"></i>'
        + '</div>'
        + '<div class="fdp-stat-info">'
        +   '<span class="fdp-stat-val">' + val + '</span>'
        +   '<span class="fdp-stat-lbl">' + label + '</span>'
        + '</div>'
        + '</div>';
}

// ── RECEIPT MODAL (public page) ───────────────────────────────

function openPublicReceipt(c) {
    var overlay = document.getElementById('receiptOverlay');
    var modal   = document.getElementById('receiptModal');
    if (!overlay || !modal) return;

    modal.innerHTML = '<div class="pub-receipt">'
        + '<div class="pub-receipt-head">'
        +   '<div style="display:flex;align-items:center;gap:8px;justify-content:center;">'
        +     '<img src="/images/nia-logo.png" style="width:30px;height:30px;object-fit:contain;" alt="NIA">'
        +     '<strong style="font-size:15px;color:#16a34a;">NIA PORTAL</strong>'
        +   '</div>'
        +   '<div style="font-size:11px;color:#6b7280;margin-top:3px;">Official Payment Receipt</div>'
        + '</div>'
        + '<hr style="border:none;border-top:2px dashed #e2e8f0;margin:12px 0;">'
        + pubRow('Receipt #',  c.receipt_no)
        + pubRow('Farmer',     c.farmer_name || c.farmer_id)
        + pubRow('Area',       c.irrigation_area || '—')
        + pubRow('Date',       c.contribution_date)
        + pubRow('Season',     c.cropping_season || '—')
        + pubRow('Method',     c.payment_method || '—')
        + '<hr style="border:none;border-top:2px dashed #e2e8f0;margin:12px 0;">'
        + '<div style="display:flex;justify-content:space-between;align-items:center;">'
        +   '<span style="font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;">Amount</span>'
        +   '<span style="font-size:22px;font-weight:900;color:#16a34a;">&#8369;' + fmtNum(c.amount) + '</span>'
        + '</div>'
        + '<div style="display:flex;justify-content:space-between;align-items:center;margin-top:8px;">'
        +   '<span style="font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;">Status</span>'
        +   '<span style="font-weight:700;color:' + (c.status === 'Paid' ? '#16a34a' : c.status === 'Overdue' ? '#dc2626' : '#d97706') + ';">' + esc(c.status) + '</span>'
        + '</div>'
        + '<button onclick="closeReceipt()" style="width:100%;margin-top:18px;padding:12px;background:#f0fdf4;color:#16a34a;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:pointer;">'
        +   '<i class="fas fa-times"></i> Close'
        + '</button>'
        + '</div>';

    overlay.classList.add('open');
}

function pubRow(label, val) {
    return '<div style="display:flex;justify-content:space-between;padding:6px 0;font-size:13px;border-bottom:1px solid #f1f5f9;">'
        + '<span style="color:#6b7280;">' + label + '</span>'
        + '<span style="font-weight:600;color:#1e293b;">' + esc(String(val ?? '—')) + '</span>'
        + '</div>';
}

function closeReceipt() {
    document.getElementById('receiptOverlay')?.classList.remove('open');
}

// ── UTILITIES ─────────────────────────────────────────────────

function fmtNum(n) {
    return Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 });
}

function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}