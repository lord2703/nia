// ============================================================
// public/js/farmer/farmer.js
// All functions previously inline in index.blade.php and
// layouts/farmer.blade.php are consolidated here.
// ============================================================

// ── AUTH PAGE ─────────────────────────────────────────────────

/**
 * Switch between Login and Register tabs on the auth page.
 * Called by: onclick="switchTab('login')" / onclick="switchTab('register')"
 */
function switchTab(tab) {
    document.querySelectorAll('.auth-tab, .auth-panel').forEach(function (el) {
        el.classList.remove('active');
    });
    var idx = tab === 'login' ? 1 : 2;
    var tabBtn = document.querySelector('.auth-tab:nth-child(' + idx + ')');
    if (tabBtn) tabBtn.classList.add('active');
    var panel = document.getElementById('panel-' + tab);
    if (panel) panel.classList.add('active');
    var container = document.getElementById('authContainer');
    if (container) container.classList.toggle('wide', tab === 'register');
}

/**
 * Toggle password visibility.
 * Called by: onclick="togglePw('loginPw', this)"
 */
function togglePw(id, btn) {
    var inp = document.getElementById(id);
    if (!inp) return;
    var isText = inp.type === 'text';
    inp.type = isText ? 'password' : 'text';
    var icon = btn.querySelector('i');
    if (icon) icon.className = isText ? 'fas fa-eye' : 'fas fa-eye-slash';
}

// ── APP LAYOUT (logged-in farmer) ─────────────────────────────

/**
 * Toggle the user dropdown menu in the top bar.
 * Called by: onclick="toggleUserMenu()"
 */
function toggleUserMenu() {
    var dropdown = document.getElementById('userDropdown');
    if (dropdown) dropdown.classList.toggle('show');
}

// Close user dropdown when clicking outside
document.addEventListener('click', function (e) {
    if (!e.target.closest('.app-user-avatar, .user-dropdown')) {
        var dropdown = document.getElementById('userDropdown');
        if (dropdown) dropdown.classList.remove('show');
    }
});

// ── RECEIPT MODAL ─────────────────────────────────────────────

/**
 * Open the receipt bottom-sheet modal with contribution data.
 * Called by: onclick="openReceipt(contribution)"
 */
function openReceipt(c) {
    var content = document.getElementById('receiptContent');
    var modal   = document.getElementById('receiptModal');
    if (!content || !modal) return;

    var statusClass = 'rv-' + String(c.status || 'pending').toLowerCase();
    var amount = Number(c.amount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 });

    content.innerHTML = [
        '<div class="receipt-header">',
        '  <div class="receipt-logo-row">',
        '    <img src="/images/nia-logo.png" alt="NIA" class="receipt-logo">',
        '    <span class="receipt-title">NIA PORTAL</span>',
        '  </div>',
        '  <div class="receipt-sub">Official Payment Receipt</div>',
        '</div>',
        '<hr class="receipt-divider">',
        rRow('Receipt #',   c.receipt_no   || '—'),
        rRow('Farmer',      c.farmer_name  || c.farmer_id || '—'),
        rRow('Area',        c.irrigation_area || '—'),
        rRow('Date',        c.contribution_date || '—'),
        rRow('Season',      c.cropping_season || '—'),
        rRow('Method',      c.payment_method  || '—'),
        '<hr class="receipt-divider">',
        '<div class="receipt-amount-row">',
        '  <span class="receipt-amount-label">AMOUNT PAID</span>',
        '  <span class="receipt-amount-val">&#8369;' + amount + '</span>',
        '</div>',
        '<div class="receipt-row" style="margin-top:8px;">',
        '  <span class="rl">Status</span>',
        '  <span class="rv ' + statusClass + '">' + esc(c.status || '—') + '</span>',
        '</div>',
        '<button class="btn-close-receipt" onclick="closeReceipt()">',
        '  <i class="fas fa-times"></i> Close',
        '</button>',
    ].join('');

    modal.classList.add('open');
}

function rRow(label, val) {
    return '<div class="receipt-row"><span class="rl">' + esc(label) + '</span><span class="rv">' + esc(String(val)) + '</span></div>';
}

/**
 * Close the receipt modal.
 * Called by: onclick="closeReceipt()" and overlay click
 */
function closeReceipt() {
    var modal = document.getElementById('receiptModal');
    if (modal) modal.classList.remove('open');
}

// ── UTILITIES ─────────────────────────────────────────────────

/**
 * HTML-escape a string to prevent XSS.
 */
function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, function (c) {
        return { '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'": '&#39;' }[c];
    });
}