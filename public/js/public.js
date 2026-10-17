// Public homepage (resources/views/public/index.blade.php).
// Search/detail endpoints come from data-* attributes on <body>, set by the Blade view.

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
    document.getElementById('siteHeader')?.classList.toggle('scrolled', window.scrollY > 50);
});

function toggleNav() {
    document.getElementById('headerNav')?.classList.toggle('open');
    document.getElementById('hamburger')?.classList.toggle('open');
}

function smoothScroll(id) {
    document.getElementById(id)?.scrollIntoView({ behavior: 'smooth' });
}

// ── Language toggle (English / Kinaray-a) ──────────────────────
// Every element carrying data-en / data-kry gets its text swapped.
var currentLang = 'en';
try {
    currentLang = localStorage.getItem('nia_lang') || 'en';
} catch (e) {}

function applyLanguage(lang) {
    document.querySelectorAll('[data-en]').forEach(function (el) {
        el.textContent = lang === 'kry' ? (el.dataset.kry || el.dataset.en) : el.dataset.en;
    });
    var label = document.getElementById('langToggleLabel');
    if (label) label.textContent = lang === 'kry' ? 'English' : 'Kinaray-a';
    document.documentElement.setAttribute('lang', lang === 'kry' ? 'hil' : 'en');
    currentLang = lang;
    try {
        localStorage.setItem('nia_lang', lang);
    } catch (e) {}
}

function toggleLanguage() {
    applyLanguage(currentLang === 'kry' ? 'en' : 'kry');
}

// ── Farmer search (PublicController@search) ────────────────────
var searchTimer;

function handleSearch(val) {
    clearTimeout(searchTimer);
    var clear = document.getElementById('searchClear');
    var dd = document.getElementById('searchDropdown');
    if (clear) clear.style.display = val ? 'block' : 'none';
    if (val.trim().length < 2) {
        dd.innerHTML = '';
        dd.style.display = 'none';
        return;
    }
    searchTimer = setTimeout(function () { fetchSearch(val.trim()); }, 300);
}

function fetchSearch(q) {
    var dd = document.getElementById('searchDropdown');
    dd.innerHTML = '<div style="padding:14px 18px;display:flex;align-items:center;gap:10px;color:#475569;font-size:13px;">'
        + '<i class="fas fa-spinner fa-spin" style="color:#166534;"></i> Searching…</div>';
    dd.style.display = 'block';

    fetch(publicPageData('searchUrl') + '?q=' + encodeURIComponent(q))
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data.length) {
                dd.innerHTML = '<div style="padding:20px 18px;text-align:center;">'
                    + '<i class="fas fa-user-slash" style="font-size:28px;color:#cbd5e1;display:block;margin-bottom:8px;"></i>'
                    + '<div style="font-size:13px;font-weight:600;color:#475569;">No farmers found</div>'
                    + '<div style="font-size:12px;color:#5b6676;margin-top:3px;">Try a different name or Farmer ID</div>'
                    + '</div>';
                return;
            }
            var colors = ['#16a34a', '#0891b2', '#7c3aed', '#dc2626', '#d97706'];
            dd.innerHTML = '<div style="padding:8px 12px 4px;font-size:10px;font-weight:800;color:#5b6676;text-transform:uppercase;letter-spacing:.8px;">'
                + data.length + ' result' + (data.length > 1 ? 's' : '') + ' found</div>'
                + data.map(function (f) {
                    var initials = f.name.split(' ').slice(0, 2).map(function (w) { return w[0] || ''; }).join('').toUpperCase();
                    var color = colors[f.farmer_id.charCodeAt(f.farmer_id.length - 1) % colors.length];
                    return '<div class="sr-item" role="button" tabindex="0" data-farmer-id="' + publicEsc(f.farmer_id) + '" onclick="loadFarmerDetail(this.dataset.farmerId)">'
                        + '<div class="sr-avatar" style="background:' + color + ';">' + publicEsc(initials) + '</div>'
                        + '<div class="sr-body">'
                        + '<div class="sr-name">' + publicEsc(f.name) + '</div>'
                        + '<div class="sr-meta">'
                        + '<span><i class="fas fa-id-card"></i> ' + publicEsc(f.farmer_id) + '</span>'
                        + '<span><i class="fas fa-map-marker-alt"></i> ' + publicEsc(f.irrigation_area) + '</span>'
                        + '<span class="sr-status ' + publicEsc(f.status.toLowerCase()) + '">' + publicEsc(f.status) + '</span>'
                        + '</div>'
                        + '</div>'
                        + '<i class="fas fa-chevron-right sr-arrow"></i>'
                        + '</div>';
                }).join('')
                + '<div style="padding:8px 14px;border-top:1px solid #f1f5f9;font-size:11px;color:#5b6676;text-align:center;">'
                + '<i class="fas fa-mouse-pointer"></i> Click a result to view contribution history'
                + '</div>';
        })
        .catch(function () {
            dd.innerHTML = '<div style="padding:16px 18px;text-align:center;color:#ef4444;font-size:13px;">'
                + '<i class="fas fa-exclamation-circle"></i> Search failed. Please try again.</div>';
        });
}

function clearSearch() {
    document.getElementById('farmerSearch').value = '';
    document.getElementById('searchClear').style.display = 'none';
    document.getElementById('searchDropdown').innerHTML = '';
    document.getElementById('searchDropdown').style.display = 'none';
    document.getElementById('farmerDetailPanel').style.display = 'none';
}

// ── Farmer detail panel (PublicController@farmerDetail) ────────
function loadFarmerDetail(id) {
    var content = document.getElementById('fdpContent');
    var loading = document.getElementById('fdpLoading');
    document.getElementById('searchDropdown').style.display = 'none';
    document.getElementById('farmerDetailPanel').style.display = 'block';
    loading.style.display = 'block';
    content.style.display = 'none';

    fetch(publicPageData('farmerUrl') + '?id=' + encodeURIComponent(id))
        .then(function (r) { return r.json(); })
        .then(function (data) {
            loading.style.display = 'none';
            content.style.display = 'block';
            if (data.error) {
                content.innerHTML = '<p style="color:#b42a1d;padding:20px;">' + publicEsc(data.error) + '</p>';
                return;
            }
            content.innerHTML = renderFarmerDetail(data);
            document.getElementById('farmerDetailPanel').scrollIntoView({ behavior: 'smooth', block: 'start' });
        })
        .catch(function () {
            loading.style.display = 'none';
            content.innerHTML = '<p style="color:#b42a1d;padding:20px;">Failed to load farmer data. Please try again.</p>';
            content.style.display = 'block';
        });
}

function renderFarmerDetail(data) {
    var f = data.farmer;
    var s = data.stats;
    var statusColor = { Paid: '#16a34a', Pending: '#d97706', Overdue: '#dc2626' };
    var statBox = function (label, amount, color, bg, border) {
        return '<div style="background:' + bg + ';border:1px solid ' + border + ';border-radius:10px;padding:14px;text-align:center;">'
            + '<div style="font-size:10px;font-weight:700;color:#475569;text-transform:uppercase;">' + label + '</div>'
            + '<div style="font-size:18px;font-weight:800;color:' + color + ';">&#8369;' + publicMoney(amount) + '</div></div>';
    };

    var html = '<div style="padding:24px;">'
        + '<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:20px;">'
        + '<div><div style="font-size:20px;font-weight:800;color:#1e293b;">' + publicEsc(f.name) + '</div>'
        + '<div style="font-size:13px;color:#475569;margin-top:2px;">' + publicEsc(f.farmer_id) + ' &bull; ' + publicEsc(f.irrigation_area) + '</div></div>'
        + '<span style="padding:5px 14px;border-radius:20px;font-size:12px;font-weight:700;background:#dcfce7;color:#166534;">' + publicEsc(f.status) + '</span>'
        + '</div>'
        + '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:20px;">'
        + statBox('Total Paid', s.paid_amt, '#16a34a', '#f0fdf4', '#bbf7d0')
        + statBox('Pending', s.pending_amt, '#d97706', '#fffbeb', '#fde68a')
        + statBox('Overdue', s.overdue_amt, '#dc2626', '#fff1f2', '#fecdd3')
        + '</div>';

    if (!data.contributions || !data.contributions.length) {
        return html + '<p style="color:#5b6676;text-align:center;padding:20px;">No contribution records found.</p></div>';
    }

    var th = function (label, align) {
        return '<th style="padding:8px 12px;text-align:' + align + ';font-size:11px;color:#475569;font-weight:700;">' + label + '</th>';
    };
    html += '<div style="font-size:12px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.4px;margin-bottom:10px;">Payment History</div>'
        + '<div style="overflow-x:auto;"><table style="width:100%;border-collapse:collapse;font-size:13px;">'
        + '<thead><tr style="background:#f8fafc;">'
        + th('Receipt', 'left') + th('Date', 'left') + th('Season', 'left') + th('Amount', 'right') + th('Status', 'center')
        + '</tr></thead><tbody>';
    data.contributions.forEach(function (c) {
        html += '<tr style="border-top:1px solid #f1f5f9;">'
            + '<td style="padding:9px 12px;font-weight:600;">' + publicEsc(c.receipt_no) + '</td>'
            + '<td style="padding:9px 12px;color:#475569;">' + publicEsc(c.contribution_date) + '</td>'
            + '<td style="padding:9px 12px;color:#475569;">' + publicEsc(c.cropping_season || '—') + '</td>'
            + '<td style="padding:9px 12px;text-align:right;font-weight:700;">&#8369;' + publicMoney(c.amount) + '</td>'
            + '<td style="padding:9px 12px;text-align:center;"><span style="padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;color:#fff;background:'
            + (statusColor[c.status] || '#64748b') + ';">' + publicEsc(c.status) + '</span></td>'
            + '</tr>';
    });
    return html + '</tbody></table></div></div>';
}

document.addEventListener('click', function (e) {
    if (!e.target.closest('#farmerSearch') && !e.target.closest('#searchDropdown')) {
        var dd = document.getElementById('searchDropdown');
        if (dd) {
            dd.innerHTML = '';
            dd.style.display = 'none';
        }
    }
});

// ── Registration modal (posts to FarmerRegistrationController@register) ──
function openRegisterModal() {
    document.getElementById('farmerRegModal').style.display = 'block';
    document.body.style.overflow = 'hidden';
}

function closeRegisterModal() {
    document.getElementById('farmerRegModal').style.display = 'none';
    document.body.style.overflow = '';
}

function hmSetStepper(step) {
    var num = document.getElementById('hmStep2Num');
    var lbl = document.getElementById('hmStep2Lbl');
    var line = document.getElementById('hmStepLine');
    var active = step === 2;
    if (num) {
        num.style.background = active ? 'linear-gradient(135deg,#15803d,#166534)' : '#e2e8f0';
        num.style.color = active ? '#fff' : '#94a3b8';
        num.style.boxShadow = active ? '0 3px 8px rgba(46,204,113,.35)' : 'none';
    }
    if (lbl) lbl.style.color = active ? '#16a34a' : '#94a3b8';
    if (line) line.style.background = active ? '#86efac' : '#e2e8f0';
}

function hmCalcAge() {
    var dob = document.getElementById('hm_dob');
    var ageEl = document.getElementById('hm_age');
    if (!dob || !ageEl || !dob.value) return;
    var age = Math.floor((Date.now() - new Date(dob.value)) / (365.25 * 24 * 3600 * 1000));
    if (age > 0) ageEl.value = age;
}

function hmGoStep2() {
    var required = { hm_name: 'Full Name', hm_dob: 'Date of Birth', hm_address: 'Address', hm_contact: 'Contact Number' };
    var missing = Object.keys(required).filter(function (id) {
        var el = document.getElementById(id);
        return !el || !el.value.trim();
    });
    if (missing.length) {
        alert('Please fill in:\n• ' + missing.map(function (id) { return required[id]; }).join('\n• '));
        return;
    }
    var area = document.getElementById('hm_area');
    if (!area || !area.value) {
        alert('Please select Irrigation Area.');
        return;
    }

    hmCalcAge();

    var name = document.getElementById('hm_name').value.trim();
    var address = document.getElementById('hm_address').value.trim();
    var months = ['Enero', 'Pebrero', 'Marso', 'Abril', 'Mayo', 'Hunyo', 'Hulyo', 'Agosto', 'Setyembre', 'Oktubre', 'Nobyembre', 'Disyembre'];
    var today = new Date();
    var set = function (id, value) {
        var el = document.getElementById(id);
        if (el) el.textContent = value;
    };
    set('hm_ag_petsa', today.getDate() + ' sang ' + months[today.getMonth()] + ', ' + today.getFullYear());
    set('hm_ag_name', name);
    set('hm_ag_addr', address);
    set('hm_ag_area', area.value + " Irrigators' Association, Inc.");
    set('hm_ag_area2', area.value);
    set('hm_ag_sig', name);
    set('hm_pledge_area', area.value);

    document.getElementById('hmStep1').style.display = 'none';
    document.getElementById('hmStep2').style.display = 'block';
    hmSetStepper(2);
}

function hmGoStep1() {
    document.getElementById('hmStep1').style.display = 'block';
    document.getElementById('hmStep2').style.display = 'none';
    hmSetStepper(1);
}

// "Single" (or blank) civil status disables the Spouse Name field, same as the admin/collector forms.
function hmApplySpouseFieldState() {
    var statusEl = document.getElementById('civil_status');
    var spouseEl = document.getElementById('spouse_name');
    if (!statusEl || !spouseEl) return;

    var isSingle = statusEl.value === 'Single' || statusEl.value === '';
    spouseEl.disabled = isSingle;
    if (isSingle) {
        spouseEl.value = '';
        spouseEl.placeholder = 'N/A — not applicable for Single';
        spouseEl.style.background = '#f1f5f9';
        spouseEl.style.cursor = 'not-allowed';
    } else {
        spouseEl.placeholder = 'Spouse full name';
        spouseEl.style.background = '';
        spouseEl.style.cursor = '';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    applyLanguage(currentLang);
    hmApplySpouseFieldState();

    document.getElementById('farmerRegModal')?.addEventListener('click', function (e) {
        if (e.target === this) closeRegisterModal();
    });
    document.getElementById('hm_area')?.addEventListener('change', function () {
        var el = document.getElementById('hm_pledge_area');
        if (el) el.textContent = this.value || '_______________';
    });
    document.getElementById('hm_dob')?.addEventListener('change', hmCalcAge);
    document.getElementById('civil_status')?.addEventListener('change', hmApplySpouseFieldState);

    // Reopen the modal after a submit so the success/validation message is visible.
    if (publicPageData('openRegister') === '1') openRegisterModal();
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeRegisterModal();
});
