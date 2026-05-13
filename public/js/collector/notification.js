// public/js/collector/notifications.js

let adminNotifInterval = null;

function getSessionRole() {
    const el = document.getElementById('sessionRole');
    return el ? el.value : 'collector';
}
function getBellEl()  { return document.getElementById('notifBell'); }
function getCountEl() { return document.getElementById('notifCount'); }
function getListEl()  { return document.getElementById('notifList'); }

function setNotifList(html) {
    const el = getListEl();
    if (el) el.innerHTML = html;
}

function getNotifUrl()     { return '/collector/ajax/get-notifications'; }
function getMarkReadUrl()  { return '/collector/ajax/mark-notifications-read'; }

function initAdminNotifications() {
    const bell = getBellEl();
    if (!bell) return;

    // Clone to remove any stale listeners added by previous AJAX swap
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

function renderAdminNotifications(notifications, unreadCount) {
    const badge = getCountEl();
    if (badge) {
        badge.textContent   = unreadCount;
        badge.style.display = unreadCount > 0 ? 'flex' : 'none';
    }

    if (!notifications || notifications.length === 0) {
        setNotifList('<div class="notif-empty"><i class="fas fa-check-circle"></i><p>No notifications yet.</p></div>');
        return;
    }

    const iconMap = {
        approved  : 'check-circle',
        rejected  : 'times-circle',
        info      : 'info-circle',
    };

    const html = notifications.map(function (n) {
        const icon = iconMap[n.type] || 'bell';
        const time = formatNotifTime(n.created_at);
        let href = n.link || '';
        if (!href.startsWith('/')) href = '/' + href;

        return '<div class="notif-item-a ' + (n.is_read == 0 ? 'unread' : '') + '"'
             + ' data-id="' + n.id + '"'
             + ' onclick="handleAdminNotifClick(this, \'' + escHtml(href) + '\')">'
             + '<div class="notif-icon-a ' + escHtml(n.type || 'info') + '">'
             +   '<i class="fas fa-' + icon + '"></i>'
             + '</div>'
             + '<div style="flex:1;min-width:0;">'
             +   '<div class="notif-text-a">' + escHtml(n.message) + '</div>'
             +   '<div class="notif-time-a"><i class="fas fa-clock"></i> ' + time + '</div>'
             + '</div>'
             + '</div>';
    }).join('');

    setNotifList(html);
}

function handleAdminNotifClick(el, href) {
    el.classList.remove('unread');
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
        document.querySelectorAll('.notif-item-a.unread').forEach(i => i.classList.remove('unread'));
        const badge = getCountEl();
        if (badge) badge.style.display = 'none';
    })
    .catch(() => {});
}

function formatNotifTime(datetimeStr) {
    if (!datetimeStr) return '—';
    const normalized = String(datetimeStr).replace(' ', 'T');
    const diff = Math.floor((Date.now() - new Date(normalized)) / 1000);
    if (isNaN(diff) || diff < 0) return '—';
    if (diff < 60)    return 'Just now';
    if (diff < 3600)  return Math.floor(diff / 60)   + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600)  + 'h ago';
    return               Math.floor(diff / 86400) + 'd ago';
}

function escHtml(str) {
    return String(str ?? '')
        .replace(/&/g,'&amp;').replace(/</g,'&lt;')
        .replace(/>/g,'&gt;').replace(/"/g,'&quot;')
        .replace(/'/g,'&#39;');
}

document.addEventListener('DOMContentLoaded', initAdminNotifications);