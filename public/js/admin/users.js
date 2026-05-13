// ============================================================
// public/js/admin/users.js
// FIX: switchUsersTab was missing — "Self-Registrations" and
//      "No Portal Account" tab buttons were not clickable.
// ============================================================

// ── Tab switching ─────────────────────────────────────────────
function switchUsersTab(tabId, btn) {
    // Hide all user tab panels
    document.querySelectorAll('.users-tab-content').forEach(function (el) {
        el.classList.remove('active');
    });
    // Deactivate all tab buttons
    document.querySelectorAll('.users-tab-btn').forEach(function (el) {
        el.classList.remove('active');
    });
    // Activate selected panel
    var panel = document.getElementById(tabId);
    if (panel) panel.classList.add('active');
    // Activate clicked button
    if (btn) btn.classList.add('active');
}

// On page load, check URL for ?tab= param and activate correct tab
document.addEventListener('DOMContentLoaded', function () {
    var tab = new URLSearchParams(window.location.search).get('tab');
    if (tab) {
        var btn = document.querySelector('[onclick*="' + tab + '"]');
        if (btn) switchUsersTab(tab, btn);
    }
});

// ── Modal helpers ─────────────────────────────────────────────
function closeModal(id) {
    document.getElementById(id)?.classList.remove('active');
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
        ? '<div style="grid-column:1/-1;"><span style="font-size:11px;font-weight:700;color:#7f8c8d;display:block;">Assigned Areas</span>'
          + '<span>' + esc(u.assigned_areas.join(', ')) + '</span></div>'
        : '';

    document.getElementById('viewUserBody').innerHTML =
        '<div style="padding:20px 24px;display:grid;grid-template-columns:1fr 1fr;gap:14px;">'
        + vRow('Username',  u.username)
        + vRow('Full Name', u.full_name)
        + '<div style="grid-column:1/-1;">' + vLabel('Email') + '<span>' + esc(u.email) + '</span></div>'
        + '<div>' + vLabel('Role') + '<span class="role-badge ' + roleClass + '">' + esc(roleLabel) + '</span></div>'
        + '<div>' + vLabel('Status') + '<span class="status-badge ' + statClass + '">'
          + esc(u.status ? u.status.charAt(0).toUpperCase() + u.status.slice(1) : '—') + '</span></div>'
        + vRow('Last Login', lastLogin)
        + areasHtml
        + '</div>';

    document.getElementById('viewUserModal').classList.add('active');
}

function vRow(label, val) {
    return '<div>' + vLabel(label) + '<span>' + esc(String(val ?? '—')) + '</span></div>';
}
function vLabel(label) {
    return '<span style="font-size:11px;font-weight:700;color:#7f8c8d;display:block;">' + label + '</span>';
}

function openEditUser(u) {
    var g = function(id) { return document.getElementById(id); };

    if (g('eu_id'))               g('eu_id').value               = u.id        ?? '';
    if (g('eu_name'))             g('eu_name').value             = u.full_name ?? '';
    if (g('eu_email'))            g('eu_email').value            = u.email     ?? '';
    if (g('eu_pass'))             g('eu_pass').value             = '';
    if (g('eu_username_display')) g('eu_username_display').value = u.username  ?? '';

    // Set role dropdown
    var roleEl = g('eu_role');
    if (roleEl) {
        roleEl.value = u.role || 'admin';
        // Show/hide areas section based on role
        toggleAreaSection('edit_areas_section', u.role || '');
    }

    // Set status dropdown
    var statusEl = g('eu_status');
    if (statusEl) statusEl.value = u.status || 'active';

    // Reset ALL area checkboxes first, then check the assigned ones
    // Blade uses id="edit_cb_IA-001" and id="edit_cb_label_IA-001"
    document.querySelectorAll('[id^="edit_cb_"]:not([id^="edit_cb_label_"])').forEach(function(cb) {
        var isAssigned = Array.isArray(u.assigned_areas) && u.assigned_areas.includes(cb.value);
        cb.checked = isAssigned;
        // Update the visual label styling
        var lbl = document.getElementById('edit_cb_label_' + cb.value);
        if (lbl) lbl.classList.toggle('checked', isAssigned);
    });

    g('editUserModal')?.classList.add('active');
}

function toggleAreaSection(sectionId, role) {
    // Handle being called with just 1 arg internally
    if (typeof role === 'undefined') {
        role      = sectionId;
        sectionId = 'edit_areas_section';
    }
    var wrap = document.getElementById(sectionId);
    if (wrap) wrap.style.display = (role === 'collector') ? 'block' : 'none';
}

function openDeleteUser(userId, username) {
    if (document.getElementById('du_id'))   document.getElementById('du_id').value   = userId;
    if (document.getElementById('du_name')) document.getElementById('du_name').textContent = username;
    document.getElementById('deleteUserModal')?.classList.add('active');
}

// ── Search / filter ───────────────────────────────────────────
function filterUsers() {
    var q    = (document.getElementById('userSearch')?.value || '').toUpperCase();
    var role = (document.getElementById('activeRoleFilter') || {}).dataset?.role || '';

    document.querySelectorAll('.user-row').forEach(function (row) {
        var matchSearch = !q || row.textContent.toUpperCase().includes(q);
        var matchRole   = !role || role === 'all' || (row.dataset.role || '') === role;
        row.style.display = (matchSearch && matchRole) ? '' : 'none';
    });
}

function setRoleFilter(role, btn) {
    document.querySelectorAll('.role-filter-btn').forEach(function (b) { b.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    // Store active role for filterUsers()
    var store = document.getElementById('activeRoleFilter');
    if (!store) {
        store = document.createElement('span');
        store.id = 'activeRoleFilter';
        store.style.display = 'none';
        document.body.appendChild(store);
    }
    store.dataset.role = role;
    filterUsers();
}

// ── Outside click / Escape to close modals ────────────────────
document.addEventListener('click', function (e) {
    ['viewUserModal', 'editUserModal', 'deleteUserModal', 'addUserModal'].forEach(function (id) {
        var m = document.getElementById(id);
        if (m && e.target === m) m.classList.remove('active');
    });
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        ['viewUserModal', 'editUserModal', 'deleteUserModal', 'addUserModal'].forEach(function (id) {
            document.getElementById(id)?.classList.remove('active');
        });
    }
});

// ── Utility ──────────────────────────────────────────────────
function esc(str) {
    return String(str ?? '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}