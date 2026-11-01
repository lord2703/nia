// public/js/admin/users.js

// ── Tab switching ─────────────────────────────────────────────
function switchUsersTab(paneId, btn) {
    document.querySelectorAll('.users-tab-pane').forEach(function (p) { p.classList.remove('active'); });
    document.querySelectorAll('.utab-btn').forEach(function (b) { b.classList.remove('active'); });
    document.getElementById(paneId)?.classList.add('active');
    if (btn) btn.classList.add('active');
}

// On page load, check URL for ?tab= param and activate correct tab
function initUsersTab() {
    var tab = new URLSearchParams(window.location.search).get('tab');
    if (tab) {
        var btn = document.querySelector('[onclick*="' + tab + '"]');
        if (btn) switchUsersTab(tab, btn);
    }
}
document.addEventListener('DOMContentLoaded', initUsersTab);
document.addEventListener('page:loaded', initUsersTab);

// ── Area section toggle (Add/Edit User modals) ────────────────
function toggleAreaSection(sectionId, role) {
    var sec = document.getElementById(sectionId);
    if (sec) sec.style.display = role === 'collector' ? 'block' : 'none';
}

// ── Checkbox label styling (irrigation area chips) ─────────────
function toggleCbLabel(cb, labelId) {
    var lbl = document.getElementById(labelId);
    if (lbl) lbl.classList.toggle('checked', cb.checked);
}

// ── Role filter chips ───────────────────────────────────────────
function setRole(role, btn) {
    document.querySelectorAll('.role-chip').forEach(function (c) { c.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    document.querySelectorAll('#usersTable tbody tr').forEach(function (row) {
        row.style.display = (role === 'all' || row.dataset.role === role) ? '' : 'none';
    });
}

// ── Search filter ───────────────────────────────────────────────
function usersApplyFilters() {
    var search = (document.getElementById('searchInput')?.value || '').toUpperCase();
    document.querySelectorAll('#usersTable tbody tr').forEach(function (row) {
        row.style.display = (!search || row.textContent.toUpperCase().includes(search)) ? '' : 'none';
    });
}

// ── Modal helpers ────────────────────────────────────────────────
function usersCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function usersOpenModal(id) {
    document.getElementById(id)?.classList.add('active');
}

function openViewUser(u) {
    var roleLabel = (u.role || '').replace('_', ' ').replace(/\b\w/g, function (l) { return l.toUpperCase(); });
    var roleClass = (u.role || '').toLowerCase().replace('_', '-');
    var statClass = (u.status || '').toLowerCase();
    var lastLogin = u.last_login
        ? new Date(u.last_login.replace(' ', 'T')).toLocaleString('en-PH', {
            timeZone: 'Asia/Manila',
            month: 'short', day: 'numeric', year: 'numeric',
            hour: '2-digit', minute: '2-digit'
        })
        : 'Never';

    var areasHtml = (u.assigned_areas && u.assigned_areas.length)
        ? '<div style="grid-column:1/-1;"><span style="font-size:11px;font-weight:700;color:#566566;display:block;">Assigned Areas</span>'
        + '<span>' + usersEsc(u.assigned_areas.join(', ')) + '</span></div>'
        : '';

    document.getElementById('viewUserBody').innerHTML =
        '<div style="padding:20px 24px;display:grid;grid-template-columns:1fr 1fr;gap:14px;">'
        + vRow('Username', u.username)
        + vRow('Full Name', u.full_name)
        + '<div style="grid-column:1/-1;">' + vLabel('Email') + '<span>' + usersEsc(u.email) + '</span></div>'
        + '<div>' + vLabel('Role') + '<span class="role-badge ' + roleClass + '">' + usersEsc(roleLabel) + '</span></div>'
        + '<div>' + vLabel('Status') + '<span class="status-badge ' + statClass + '">'
        + usersEsc(u.status ? u.status.charAt(0).toUpperCase() + u.status.slice(1) : '—') + '</span></div>'
        + vRow('Last Login', lastLogin)
        + areasHtml
        + '</div>';

    document.getElementById('viewUserModal').classList.add('active');
}

function vRow(label, val) {
    return '<div>' + vLabel(label) + '<span>' + usersEsc(String(val ?? '—')) + '</span></div>';
}
function vLabel(label) {
    return '<span style="font-size:11px;font-weight:700;color:#566566;display:block;">' + label + '</span>';
}

function openEditUser(u) {
    var g = function (id) { return document.getElementById(id); };

    if (g('eu_id')) g('eu_id').value = u.id ?? '';
    if (g('eu_name')) g('eu_name').value = u.full_name ?? '';
    if (g('eu_email')) g('eu_email').value = u.email ?? '';
    if (g('eu_pass')) g('eu_pass').value = '';
    if (g('eu_username_display')) g('eu_username_display').value = u.username ?? '';

    var roleEl = g('eu_role');
    if (roleEl) {
        roleEl.value = u.role || 'admin';
        toggleAreaSection('edit_areas_section', u.role || '');
    }

    var statusEl = g('eu_status');
    if (statusEl) statusEl.value = u.status || 'active';

    // Blade uses id="edit_cb_IA-001" and id="edit_cb_label_IA-001"
    document.querySelectorAll('[id^="edit_cb_"]:not([id^="edit_cb_label_"])').forEach(function (cb) {
        var isAssigned = Array.isArray(u.assigned_areas) && u.assigned_areas.includes(cb.value);
        cb.checked = isAssigned;
        var lbl = document.getElementById('edit_cb_label_' + cb.value);
        if (lbl) lbl.classList.toggle('checked', isAssigned);
    });

    g('editUserModal')?.classList.add('active');
}

// ── Outside click / Escape to close modals ─────────────────────
document.addEventListener('click', function (e) {
    ['viewUserModal', 'editUserModal', 'addUserModal'].forEach(function (id) {
        var m = document.getElementById(id);
        if (m && e.target === m) m.classList.remove('active');
    });
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        ['viewUserModal', 'editUserModal', 'addUserModal'].forEach(function (id) {
            document.getElementById(id)?.classList.remove('active');
        });
    }
});

// ── Utility ─────────────────────────────────────────────────────
function usersEsc(str) {
    return String(str ?? '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}