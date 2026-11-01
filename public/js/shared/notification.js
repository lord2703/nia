// Topbar notification bell for both layouts (layouts/admin.blade.php and layouts/collector.blade.php).
// Endpoints come from <body data-notif-url> (Admin\NotificationController or Collector\NotificationController),
// built with url() so they also work when the site is hosted in a subfolder.

let notifPollTimer = null;
const selectedNotifIds = new Set();

// Poll interval for new notifications; the list also refreshes when the tab becomes visible again.
const NOTIF_POLL_MS = 20000;

function notifBase() {
    return document.body.dataset.notifUrl.replace(/\/+$/, '') + '/';
}

// Stored notification links are relative ("admin/farmers?tab=pending").
function notifLink(link) {
    return document.body.dataset.baseUrl.replace(/\/+$/, '') + '/' + String(link || '').replace(/^\/+/, '');
}

function getBellEl()  { return document.getElementById('notifBellAdmin') || document.getElementById('notifBell'); }
function getCountEl() { return document.getElementById('adminNotifCount') || document.getElementById('notifCount'); }
function getListEl()  { return document.getElementById('adminNotifList') || document.getElementById('notifList'); }

// The dropdown gets .is-empty when there is nothing listed, which hides "Delete all / Mark all read".
function setNotifList(html, empty) {
    const el = getListEl();
    if (!el) return;
    el.innerHTML = html;
    el.closest('.notif-dropdown')?.classList.toggle('is-empty', !!empty);
}

function notifEmpty(icon, title, sub) {
    return '<div class="notif-empty">'
        + '<span class="notif-empty-icon"><i class="fas fa-' + icon + '" aria-hidden="true"></i></span>'
        + '<p class="notif-empty-title">' + title + '</p>'
        + (sub ? '<p class="notif-empty-sub">' + sub + '</p>' : '')
        + '</div>';
}

function notifPost(action, body) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    return fetch(notifBase() + action, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-CSRF-TOKEN': csrfToken },
        body: body || '',
    });
}

// Called on page load and again by navigate.js after each AJAX page swap (the admin topbar is re-rendered).
function initAdminNotifications() {
    const bell = getBellEl();
    if (!bell || bell.dataset.notifBound) return;
    bell.dataset.notifBound = '1';

    // The bell <button> opens the dropdown next to it; Escape closes it and returns focus to the bell.
    const btn = bell.querySelector('.notif-bell-btn') || bell;
    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        setNotifOpen(!bell.classList.contains('open'));
    });
    bell.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && bell.classList.contains('open')) {
            setNotifOpen(false);
            btn.focus();
        }
    });

    bell.querySelector('.notif-dropdown')?.addEventListener('click', function (e) {
        e.stopPropagation();
    });

    fetchAdminNotifications();
    if (notifPollTimer) clearInterval(notifPollTimer);
    notifPollTimer = setInterval(fetchAdminNotifications, NOTIF_POLL_MS);
}

// Browsers slow down timers in background tabs, so catch up as soon as the tab is shown again.
document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible' && getBellEl()) fetchAdminNotifications();
});
window.addEventListener('online', function () {
    if (getBellEl()) fetchAdminNotifications();
});

// Phones: a topbar dropdown (this one and the search panel in search.js) spans the screen just under its button.
// It is position: fixed in the CSS, but the admin topbar's backdrop-filter makes "fixed" relative to the topbar,
// so the panel's real position is measured and corrected. Desktop: the stylesheet places it.
const DROPDOWN_PHONE = window.matchMedia('(max-width: 768px)');

function placeUnderButton(panel, btn) {
    if (!panel || !btn) return;
    panel.style.top = panel.style.left = panel.style.right = panel.style.width = '';
    if (!DROPDOWN_PHONE.matches) return;
    panel.style.top = '0px';
    panel.style.left = '0px';
    panel.style.right = 'auto';
    panel.style.width = (document.documentElement.clientWidth - 24) + 'px';
    const origin = panel.getBoundingClientRect();
    panel.style.top = (btn.getBoundingClientRect().bottom + 8 - origin.top) + 'px';
    panel.style.left = (12 - origin.left) + 'px';
}

function setNotifOpen(open) {
    const bell = getBellEl();
    if (!bell) return;
    const btn = bell.querySelector('.notif-bell-btn');
    bell.classList.toggle('open', open);
    if (open) placeUnderButton(bell.querySelector('.notif-dropdown'), btn || bell);
    btn?.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open) fetchAdminNotifications();
}

document.addEventListener('click', function (e) {
    const bell = getBellEl();
    if (bell && bell.classList.contains('open') && !bell.contains(e.target)) setNotifOpen(false);
});

function fetchAdminNotifications() {
    fetch(notifBase() + 'get-notifications?_=' + Date.now(), {
        credentials: 'same-origin',
        cache: 'no-store',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    })
        .then(function (r) {
            // 401 = the session timed out (EnforcesSessionTimeout); a redirect means the login page came back
            // instead of JSON. Either way polling stops and the page reloads into the login screen.
            if (r.status === 401 || r.redirected) {
                if (notifPollTimer) clearInterval(notifPollTimer);
                notifPollTimer = null;
                window.location.reload();
                return null;
            }
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        })
        .then(function (data) {
            if (!data) return;
            if (!data.success) {
                setNotifList(notifEmpty('exclamation-circle', 'Could not load notifications', 'Please try again in a moment.'), true);
                return;
            }
            renderAdminNotifications(data.notifications, data.unread_count);
        })
        .catch(function (err) {
            console.warn('Notification fetch error:', err);
            setNotifList(notifEmpty('wifi', 'Could not reach the server', 'Check the internet connection.'), true);
        });
}

function renderAdminNotifications(notifications, unreadCount) {
    const badge = getCountEl();
    if (badge) {
        badge.textContent = unreadCount;
        badge.style.display = unreadCount > 0 ? 'flex' : 'none';
    }

    selectedNotifIds.clear();
    updateNotifDeleteBar();

    if (!notifications || notifications.length === 0) {
        setNotifList(notifEmpty('bell-slash', "You're all caught up", 'Registration updates and payment alerts will show up here.'), true);
        return;
    }

    const iconMap = {
        new_registration: 'user-plus',
        approved: 'check-circle',
        rejected: 'times-circle',
        overdue_contribution: 'exclamation-circle',
        pending_overdue_contribution: 'clock',
        info: 'info-circle',
    };

    setNotifList(notifications.map(function (n) {
        const href = notifLink(n.link);
        const unread = Number(n.is_read) === 0;
        const open = 'handleAdminNotifClick(this.closest(\'.notif-item-a\'))';

        return '<div class="notif-item-a ' + (unread ? 'unread' : '') + '" data-id="' + Number(n.id) + '" data-href="' + escHtml(href) + '">'
            + '<input type="checkbox" class="notif-checkbox" aria-label="Select notification" onclick="event.stopPropagation(); toggleNotifSelect(' + Number(n.id) + ', this)">'
            + (unread ? '<span class="notif-unread-dot" title="Unread"></span>' : '')
            + '<div class="notif-icon-a ' + escHtml(n.type || 'info') + '" onclick="' + open + '">'
            + '<i class="fas fa-' + (iconMap[n.type] || 'bell') + '"></i>'
            + '</div>'
            + '<div style="flex:1;min-width:0;cursor:pointer;" role="button" tabindex="0" onclick="' + open + '">'
            + '<div class="notif-text-a">' + escHtml(n.message) + '</div>'
            + '<div class="notif-time-a"><i class="fas fa-clock"></i> ' + formatNotifTime(n.created_at) + '</div>'
            + '</div>'
            + '</div>';
    }).join(''));
}

function toggleNotifSelect(id, checkbox) {
    if (checkbox.checked) selectedNotifIds.add(id);
    else selectedNotifIds.delete(id);
    updateNotifDeleteBar();
}

function updateNotifDeleteBar() {
    const bar = document.getElementById('notifDeleteBar');
    const count = document.getElementById('notifSelCount');
    if (count) count.textContent = selectedNotifIds.size;
    if (bar) bar.style.display = selectedNotifIds.size > 0 ? 'flex' : 'none';
}

function deleteSelectedNotifs() {
    if (selectedNotifIds.size === 0) return;
    if (!confirm('Delete ' + selectedNotifIds.size + ' selected notification(s)?')) return;

    notifPost('delete-notifications', 'ids=' + Array.from(selectedNotifIds).join(','))
        .then(function (r) { return r.json(); })
        .then(function () { fetchAdminNotifications(); })
        .catch(function () { alert('Network error. Please try again.'); });
}

function deleteAllNotifs() {
    if (!getListEl()?.querySelector('.notif-item-a')) return;
    if (!confirm('Delete ALL notifications? This cannot be undone.')) return;

    notifPost('delete-notifications', 'ids=all')
        .then(function (r) { return r.json(); })
        .then(function () { fetchAdminNotifications(); })
        .catch(function () { alert('Network error. Please try again.'); });
}

// Marks everything read, then follows the notification's link.
function handleAdminNotifClick(el) {
    const href = el.dataset.href || notifLink('');
    notifPost('mark-notifications-read').finally(function () {
        if (typeof window.navigate === 'function') {
            window.navigate(href, true);
        } else {
            window.location.href = href;
        }
    });
}

function adminMarkAllRead() {
    notifPost('mark-notifications-read')
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data.success) return;
            document.querySelectorAll('.notif-item-a.unread').forEach(function (item) {
                item.classList.remove('unread');
                item.querySelector('.notif-unread-dot')?.remove();
            });
            const badge = getCountEl();
            if (badge) badge.style.display = 'none';
        })
        .catch(function () {});
}

// notifications.created_at is stored in UTC without a zone suffix, so "Z" is added before parsing.
function formatNotifTime(datetimeStr) {
    if (!datetimeStr) return '—';

    let normalized = String(datetimeStr).replace(' ', 'T');
    if (!/[zZ]|[+-]\d\d:?\d\d$/.test(normalized)) normalized += 'Z';

    const then = new Date(normalized);
    if (isNaN(then.getTime())) return '—';

    const diff = Math.floor(Math.max(0, Date.now() - then.getTime()) / 1000);
    if (diff < 60) return 'Just now';
    if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';

    return then.toLocaleDateString('en-PH', { timeZone: 'Asia/Manila', month: 'short', day: 'numeric', year: 'numeric' });
}

function escHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;').replace(/</g, '&lt;')
        .replace(/>/g, '&gt;').replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

document.addEventListener('DOMContentLoaded', initAdminNotifications);
document.addEventListener('page:loaded', initAdminNotifications);
