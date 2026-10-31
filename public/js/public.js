// Public pages (public/index, public/register and public/privacy): header, language toggle,
// and the homepage status search. Search/detail endpoints come from data-* attributes on <body>.

function publicPageData(key) {
    return document.body.dataset[key] || '';
}

function publicEsc(str) {
    return String(str ?? '').replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

function publicMoney(n) {
    return Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 });
}

// ── Header ─────────────────────────────────────────────────────
window.addEventListener('scroll', function () {
    document.getElementById('siteHeader')?.classList.toggle('scrolled', window.scrollY > 10);
});

function toggleNav() {
    var open = document.getElementById('headerNav')?.classList.toggle('open');
    var btn = document.getElementById('hamburger');
    if (btn) {
        btn.classList.toggle('open', !!open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
}

function smoothScroll(id) {
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' });
}

// ── Language toggle (English / Kinaray-a) ──────────────────────
// Every element carrying data-en / data-kry gets its text swapped; data-ph-* does the same for placeholders.
var currentLang = 'en';
try {
    currentLang = localStorage.getItem('nia_lang') || 'en';
} catch (e) {}

// Text built in this file; t() returns it in the current language.
var KINARAYA = {
    'Searching…': 'Nagapangita…',
    'No farmers found': 'Wala sing nakita nga mangunguma',
    'Try a different name or Farmer ID': 'Tilawi ang iban nga ngalan ukon Farmer ID',
    'Search failed. Please try again.': 'Wala nag-ubra ang pagpangita. Tilawi liwat.',
    'result found': 'ka resulta',
    'results found': 'ka resulta',
    'Click a result to view contribution history': 'I-click ang resulta para makita ang history sang kontribusyon',
    'Failed to load farmer data. Please try again.': 'Wala nakarga ang datos sang mangunguma. Tilawi liwat.',
    'Total Paid': 'Kabilugan nga Bayad',
    'Pending': 'Ara pa',
    'Overdue': 'Lapaw na sa Petsa',
    'Paid': 'Bayad na',
    'Active': 'Aktibo',
    'Inactive': 'Indi Aktibo',
    'Payment History': 'History sang Bayad',
    'No contribution records found.': 'Wala sing record sang kontribusyon.',
    'Receipt': 'Resibo',
    'Date': 'Petsa',
    'Season': 'Season',
    'Amount': 'Kantidad',
    'Status': 'Status',
};

function t(en) {
    return currentLang === 'kry' && KINARAYA[en] ? KINARAYA[en] : en;
}

function applyLanguage(lang) {
    currentLang = lang;
    document.querySelectorAll('[data-en]').forEach(function (el) {
        el.textContent = lang === 'kry' ? (el.dataset.kry || el.dataset.en) : el.dataset.en;
    });
    document.querySelectorAll('[data-ph-en]').forEach(function (el) {
        el.placeholder = lang === 'kry' ? (el.dataset.phKry || el.dataset.phEn) : el.dataset.phEn;
    });
    var label = document.getElementById('langToggleLabel');
    if (label) label.textContent = lang === 'kry' ? 'English' : 'Kinaray-a';
    document.documentElement.setAttribute('lang', lang === 'kry' ? 'hil' : 'en');
    try {
        localStorage.setItem('nia_lang', lang);
    } catch (e) {}

    // Records already on screen follow the language too.
    var content = document.getElementById('fdpContent');
    if (content && lastDetail) content.innerHTML = renderFarmerDetail(lastDetail);
}

function toggleLanguage() {
    applyLanguage(currentLang === 'kry' ? 'en' : 'kry');
}

// ── Farmer search (PublicController@search) ────────────────────
var searchTimer;
var lastDetail = null;

function hideDropdown() {
    var dd = document.getElementById('searchDropdown');
    if (!dd) return;
    dd.innerHTML = '';
    dd.style.display = 'none';
}

function handleSearch(val) {
    clearTimeout(searchTimer);
    document.getElementById('searchClear').hidden = !val;
    if (val.trim().length < 2) {
        hideDropdown();
        return;
    }
    searchTimer = setTimeout(function () { fetchSearch(val.trim()); }, 300);
}

// The Search button and Enter search straight away instead of waiting for the typing pause.
function runSearch() {
    var input = document.getElementById('farmerSearch');
    clearTimeout(searchTimer);
    if (input.value.trim().length < 2) {
        input.focus();
        return;
    }
    fetchSearch(input.value.trim());
}

function searchKeydown(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        runSearch();
    } else if (e.key === 'Escape') {
        hideDropdown();
    }
}

function fetchSearch(q) {
    var dd = document.getElementById('searchDropdown');
    dd.innerHTML = '<div class="sr-state is-loading"><i class="fas fa-spinner fa-spin" aria-hidden="true"></i> ' + t('Searching…') + '</div>';
    dd.style.display = 'block';

    fetch(publicPageData('searchUrl') + '?q=' + encodeURIComponent(q))
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data.length) {
                dd.innerHTML = '<div class="sr-state"><i class="fas fa-user-slash" aria-hidden="true"></i>'
                    + '<strong>' + t('No farmers found') + '</strong>' + t('Try a different name or Farmer ID') + '</div>';
                return;
            }
            dd.innerHTML = '<div class="sr-head">' + data.length + ' ' + t(data.length > 1 ? 'results found' : 'result found') + '</div>'
                + data.map(function (f) {
                    return '<div class="sr-item" role="button" tabindex="0" data-farmer-id="' + publicEsc(f.farmer_id) + '" onclick="loadFarmerDetail(this.dataset.farmerId)">'
                        + '<div class="sr-avatar" aria-hidden="true">' + publicEsc(initialsOf(f.name)) + '</div>'
                        + '<div class="sr-body">'
                        + '<div class="sr-name">' + publicEsc(f.name) + '</div>'
                        + '<div class="sr-meta">'
                        + '<span><i class="fas fa-id-card" aria-hidden="true"></i>' + publicEsc(f.farmer_id) + '</span>'
                        + '<span><i class="fas fa-map-marker-alt" aria-hidden="true"></i>' + publicEsc(f.irrigation_area) + '</span>'
                        + '</div>'
                        + '</div>'
                        + '<i class="fas fa-chevron-right sr-arrow" aria-hidden="true"></i>'
                        + '</div>';
                }).join('')
                + '<div class="sr-foot">' + t('Click a result to view contribution history') + '</div>';
        })
        .catch(function () {
            dd.innerHTML = '<div class="sr-state is-error">' + t('Search failed. Please try again.') + '</div>';
        });
}

function initialsOf(name) {
    return String(name || '').split(' ').filter(Boolean).slice(0, 2).map(function (w) { return w[0]; }).join('').toUpperCase();
}

function clearSearch() {
    var input = document.getElementById('farmerSearch');
    input.value = '';
    document.getElementById('searchClear').hidden = true;
    hideDropdown();
    document.getElementById('farmerDetailPanel').style.display = 'none';
    lastDetail = null;
    input.focus();
}

// ── Farmer detail panel (PublicController@farmerDetail) ────────
// pin = last 4 contact digits, only used when Settings → Public lookup is the private option.
function loadFarmerDetail(id, pin) {
    var content = document.getElementById('fdpContent');
    var loading = document.getElementById('fdpLoading');
    var panel = document.getElementById('farmerDetailPanel');
    hideDropdown();
    panel.style.display = 'block';
    loading.style.display = 'block';
    content.style.display = 'none';
    lastDetail = null;

    fetch(publicPageData('farmerUrl') + '?id=' + encodeURIComponent(id) + (pin ? '&pin=' + encodeURIComponent(pin) : ''))
        .then(function (r) { return r.json(); })
        .then(function (data) {
            loading.style.display = 'none';
            content.style.display = 'block';
            if (data.error) {
                content.innerHTML = '<p class="fd-error" role="alert">' + publicEsc(data.error) + '</p>';
                return;
            }
            lastDetail = data;
            content.innerHTML = renderFarmerDetail(data);
            panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
        })
        .catch(function () {
            loading.style.display = 'none';
            content.innerHTML = '<p class="fd-error" role="alert">' + t('Failed to load farmer data. Please try again.') + '</p>';
            content.style.display = 'block';
        });
}

function statusPill(status) {
    return '<span class="fd-pill is-' + publicEsc(String(status).toLowerCase()) + '">' + publicEsc(t(status)) + '</span>';
}

function renderFarmerDetail(data) {
    var f = data.farmer;
    var s = data.stats;
    var total = function (label, amount, cls) {
        return '<div class="fd-total"><div class="fd-total-lbl">' + t(label) + '</div>'
            + '<div class="fd-total-num ' + cls + '">&#8369;' + publicMoney(amount) + '</div></div>';
    };

    var html = '<div class="fd-card">'
        + '<div class="fd-head">'
        + '<div class="fd-avatar" aria-hidden="true">' + publicEsc(initialsOf(f.name)) + '</div>'
        + '<div class="fd-who"><div class="fd-name">' + publicEsc(f.name) + '</div>'
        + '<div class="fd-meta">' + publicEsc(f.farmer_id) + ' &bull; ' + publicEsc(f.irrigation_area) + '</div></div>'
        + statusPill(f.status)
        + '</div>'
        + '<div class="fd-totals">'
        + total('Total Paid', s.paid_amt, 'is-paid')
        + total('Pending', s.pending_amt, 'is-pending')
        + total('Overdue', s.overdue_amt, 'is-overdue')
        + '</div>'
        + '<div class="fd-section">' + t('Payment History') + '</div>';

    if (!data.contributions || !data.contributions.length) {
        return html + '<p class="fd-empty">' + t('No contribution records found.') + '</p></div>';
    }

    var cell = function (label, value, cls) {
        return '<td data-label="' + t(label) + '"' + (cls ? ' class="' + cls + '"' : '') + '>' + value + '</td>';
    };
    html += '<div class="fd-table-wrap"><table class="fd-table">'
        + '<thead><tr><th>' + t('Receipt') + '</th><th>' + t('Date') + '</th><th>' + t('Season') + '</th>'
        + '<th class="is-num">' + t('Amount') + '</th><th>' + t('Status') + '</th></tr></thead><tbody>';
    data.contributions.forEach(function (c) {
        html += '<tr>'
            + cell('Receipt', publicEsc(c.receipt_no), 'is-key')
            + cell('Date', publicEsc(c.contribution_date))
            + cell('Season', publicEsc(c.cropping_season || '—'))
            + cell('Amount', '&#8369;' + publicMoney(c.amount), 'is-num')
            + cell('Status', statusPill(c.status))
            + '</tr>';
    });
    return html + '</tbody></table></div></div>';
}

document.addEventListener('click', function (e) {
    if (!e.target.closest('.search-box-wrap')) hideDropdown();
});

document.addEventListener('DOMContentLoaded', function () {
    applyLanguage(currentLang);
});
