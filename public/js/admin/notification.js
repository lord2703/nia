// ============================================================
// public/js/admin/notification.js
// Copy this same file to: public/js/collector/notification.js
// ============================================================

let adminNotifInterval = null;
const selectedNotifIds = new Set();

function getSessionRole() {
    const el = document.getElementById('sessionRole');
    return el ? el.value : 'admin';
}
function getBellEl()  { return document.getElementById('notifBellAdmin') || document.getElementById('notifBell'); }
function getCountEl() { return document.getElementById('adminNotifCount') || document.getElementById('notifCount'); }
function getListEl()  { return document.getElementById('adminNotifList')  || document.getElementById('notifList'); }

function setNotifList(html) {
    const el = getListEl();
    if (el) el.innerHTML = html;
}

function getNotifUrl() {
    const role = getSessionRole();
    return role === 'collector'
        ? '/collector/ajax/get-notifications'
        : '/admin/ajax/get-notifications';
}

function getMarkReadUrl() {
    const role = getSessionRole();
    return role === 'collector'
        ? '/collector/ajax/mark-notifications-read'
        : '/admin/ajax/mark-notifications-read';
}

function getDeleteUrl() {
    const role = getSessionRole();
    return role === 'collector'
        ? '/collector/ajax/delete-notifications'
        : '/admin/ajax/delete-notifications';
}

// ── Init ──────────────────────────────────────────────────────
function initAdminNotifications() {
    const bell = getBellEl();
    if (!bell) return;

    const newBell = bell.cloneNode(true);
    bell.parentNode.replaceChild(newBell, bell);

    newBell.addEventListener('click', function (e) {
        e.stopPropagation();
        const wasOpen = newBell.classList.contains('open');
        newBell.classList.toggle('open');
        if (!wasOpen) fetchAdminNotifications();
    });

    document.addEventListener('click', function (e) {
        if (!newBell.contains(e.target)) newBell.classList.remove('open');
    });

    const dropdown = newBell.querySelector('.notif-dropdown');
    if (dropdown) dropdown.addEventListener('click', e => e.stopPropagation());

    fetchAdminNotifications();
    if (adminNotifInterval) clearInterval(adminNotifInterval);
    adminNotifInterval = setInterval(fetchAdminNotifications, 20000);
}

// ── Fetch ─────────────────────────────────────────────────────
function fetchAdminNotifications() {
    const url = getNotifUrl() + '?_=' + Date.now();
    fetch(url, { credentials: 'same-origin' })
        .then(r => {
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(data => {
            if (!data.success) {
                setNotifList('<div class="notif-empty"><i class="fas fa-exclamation-circle"></i><p>Could not load notifications.</p></div>');
                return;
            }
            renderAdminNotifications(data.notifications, data.unread_count);
        })
        .catch(err => {
            console.warn('Notification fetch error:', err);
            setNotifList('<div class="notif-empty"><i class="fas fa-wifi"></i><p>Could not reach server.</p></div>');
        });
}

// ── Render ────────────────────────────────────────────────────
function renderAdminNotifications(notifications, unreadCount) {
    const badge = getCountEl();
    if (badge) {
        badge.textContent   = unreadCount;
        badge.style.display = unreadCount > 0 ? 'flex' : 'none';
    }

    selectedNotifIds.clear();
    updateNotifDeleteBar();

    if (!notifications || notifications.length === 0) {
        setNotifList('<div class="notif-empty"><i class="fas fa-check-circle"></i><p>No notifications yet.</p></div>');
        return;
    }

    const iconMap = {
        new_registration             : 'user-plus',
        approved                     : 'check-circle',
        rejected                     : 'times-circle',
        overdue_contribution         : 'exclamation-circle',
        pending_overdue_contribution : 'clock',
        info                         : 'info-circle',
    };

    const html = notifications.map(function (n) {
        const icon = iconMap[n.type] || 'bell';
        const time = formatNotifTime(n.created_at);
        let href = n.link || '';
        if (!href.startsWith('/')) href = '/' + href;
        const unread = n.is_read == 0;

        return '<div class="notif-item-a ' + (unread ? 'unread' : '') + '" data-id="' + n.id + '">'
             + '<input type="checkbox" class="notif-checkbox" onclick="event.stopPropagation(); toggleNotifSelect(' + n.id + ', this)">'
             + (unread ? '<span class="notif-unread-dot" title="Unread"></span>' : '')
             + '<div class="notif-icon-a ' + escHtml(n.type || 'info') + '" onclick="handleAdminNotifClick(this.closest(\'.notif-item-a\'), \'' + escHtml(href) + '\')">'
             +   '<i class="fas fa-' + icon + '"></i>'
             + '</div>'
             + '<div style="flex:1;min-width:0;cursor:pointer;" onclick="handleAdminNotifClick(this.closest(\'.notif-item-a\'), \'' + escHtml(href) + '\')">'
             +   '<div class="notif-text-a">' + escHtml(n.message) + '</div>'
             +   '<div class="notif-time-a"><i class="fas fa-clock"></i> ' + time + '</div>'
             + '</div>'
             + '</div>';
    }).join('');

    setNotifList(html);
}

// ── Checkbox selection ─────────────────────────────────────────
function toggleNotifSelect(id, checkbox) {
    if (checkbox.checked) selectedNotifIds.add(id);
    else selectedNotifIds.delete(id);
    updateNotifDeleteBar();
}

function updateNotifDeleteBar() {
    const bar   = document.getElementById('notifDeleteBar');
    const count = document.getElementById('notifSelCount');
    if (count) count.textContent = selectedNotifIds.size;
    if (bar) bar.style.display = selectedNotifIds.size > 0 ? 'flex' : 'none';
}

function deleteSelectedNotifs() {
    if (selectedNotifIds.size === 0) return;
    if (!confirm('Delete ' + selectedNotifIds.size + ' selected notification(s)?')) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    fetch(getDeleteUrl(), {
        method      : 'POST',
        credentials : 'same-origin',
        headers     : { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrfToken },
        body        : 'ids=' + Array.from(selectedNotifIds).join(',')
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            selectedNotifIds.forEach(id => {
                document.querySelector('.notif-item-a[data-id="' + id + '"]')?.remove();
            });
        }
        selectedNotifIds.clear();
        updateNotifDeleteBar();
        if (getListEl() && getListEl().children.length === 0) {
            setNotifList('<div class="notif-empty"><i class="fas fa-check-circle"></i><p>No notifications yet.</p></div>');
        }
    })
    .catch(() => { alert('Network error. Please try again.'); });
}

// ── Delete ALL notifications ────────────────────────────────────
function deleteAllNotifs() {
    const total = getListEl()?.querySelectorAll('.notif-item-a').length || 0;
    if (total === 0) return;
    if (!confirm('Delete ALL notifications? This cannot be undone.')) return;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    fetch(getDeleteUrl(), {
        method      : 'POST',
        credentials : 'same-origin',
        headers     : { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrfToken },
        body        : 'ids=all'
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            selectedNotifIds.clear();
            updateNotifDeleteBar();
            setNotifList('<div class="notif-empty"><i class="fas fa-check-circle"></i><p>No notifications yet.</p></div>');
            const badge = getCountEl();
            if (badge) badge.style.display = 'none';
        }
    })
    .catch(() => { alert('Network error. Please try again.'); });
}

// ── Click handler ─────────────────────────────────────────────
function handleAdminNotifClick(el, href) {
    el.classList.remove('unread');
    el.querySelector('.notif-unread-dot')?.remove();
    const remaining = document.querySelectorAll('.notif-item-a.unread').length;
    const badge = getCountEl();
    if (badge) {
        badge.textContent   = remaining;
        badge.style.display = remaining > 0 ? 'flex' : 'none';
    }
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    fetch(getMarkReadUrl(), {
        method      : 'POST',
        credentials : 'same-origin',
        headers     : { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrfToken },
        body        : ''
    }).finally(() => { window.location.href = href; });
}

// ── Mark all read ─────────────────────────────────────────────
function adminMarkAllRead() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    fetch(getMarkReadUrl(), {
        method      : 'POST',
        credentials : 'same-origin',
        headers     : { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrfToken },
        body        : ''
    })
    .then(r => r.json())
    .then(data => {
        if (!data.success) return;
        document.querySelectorAll('.notif-item-a.unread').forEach(i => {
            i.classList.remove('unread');
            i.querySelector('.notif-unread-dot')?.remove();
        });
        const badge = getCountEl();
        if (badge) badge.style.display = 'none';
    })
    .catch(() => {});
}

// ── Time formatter ────────────────────────────────────────────
// ROOT CAUSE: Laravel stores `created_at` as UTC in the database.
// When JS does new Date("2026-05-17T02:52:00") with NO timezone suffix,
// browsers treat it as LOCAL time (PH = UTC+8), so a UTC timestamp
// looks 8 hours older than it actually is → "8h ago" when it's "Just now".
//
// FIX: append "Z" so JS correctly parses it as UTC, then diff
// against Date.now() (which is always UTC milliseconds).
function formatNotifTime(datetimeStr) {
    if (!datetimeStr) return '—';

    let normalized = String(datetimeStr).replace(' ', 'T');

    if (!normalized.includes('+') && !normalized.toLowerCase().includes('z')) {
        normalized += 'Z';
    }

    const then = new Date(normalized);
    if (isNaN(then.getTime())) return '—';

    const diff = Math.floor(Math.max(0, Date.now() - then.getTime()) / 1000);

    if (diff < 60)     return 'Just now';
    if (diff < 3600)   return Math.floor(diff / 60)    + 'm ago';
    if (diff < 86400)  return Math.floor(diff / 3600)  + 'h ago';
    if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';

    return then.toLocaleDateString('en-PH', {
        timeZone : 'Asia/Manila',
        month    : 'short',
        day      : 'numeric',
        year     : 'numeric',
    });
}

// ── HTML escape ───────────────────────────────────────────────
function escHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', initAdminNotifications);