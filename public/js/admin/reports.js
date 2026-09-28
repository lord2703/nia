// Admin Reports page (resources/views/admin/reports.blade.php). Generating posts to ReportController::generate().

// Local YYYY-MM-DD (toISOString() would give the UTC date).
function reportsDate(d) {
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
}

var activeBadge = 'all';

function openGenerateModal(reportId, reportTitle) {
    var overlay = document.getElementById('rptOverlay');
    var box     = document.getElementById('rptBox');
    if (!overlay || !box) return;

    document.getElementById('genReportId').value    = reportId;
    document.getElementById('rptTitle').textContent = reportTitle;

    var today    = new Date();
    document.getElementById('genFrom').value = reportsDate(new Date(today.getFullYear(), today.getMonth(), 1));
    document.getElementById('genTo').value   = reportsDate(today);

    var genArea = document.getElementById('genArea');
    if (genArea) genArea.value = '';
    var genSeason = document.getElementById('genSeason');
    if (genSeason) genSeason.value = '';

    var matchCard = document.querySelector('.report-card[data-report-id="' + reportId + '"]');
    var seasonWrap = document.getElementById('genSeasonWrap');
    if (seasonWrap) seasonWrap.style.display = (matchCard && matchCard.dataset.hasSeason === '1') ? 'block' : 'none';

    var btn = document.getElementById('genBtn');
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-play"></i> Generate'; }

    // Copies moved under <body> on an earlier visit are left behind by navigate.js swaps.
    document.querySelectorAll('#rptOverlay, #rptBox').forEach(function(el) {
        if (el !== overlay && el !== box) el.remove();
    });

    // Moved under <body> so .main-content's overflow and pointer-events don't clip the modal.
    if (overlay.parentElement !== document.body) document.body.appendChild(overlay);
    if (box.parentElement     !== document.body) document.body.appendChild(box);

    var mc = document.querySelector('.main-content');
    if (mc) mc.style.pointerEvents = '';

    overlay.style.display = 'block';
    box.style.display     = 'flex';
}

function reportsCloseModal() {
    var overlay = document.getElementById('rptOverlay');
    var box     = document.getElementById('rptBox');
    if (overlay) overlay.style.display = 'none';
    if (box)     box.style.display     = 'none';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') reportsCloseModal();
});

function handleGenerate(e) {
    var btn = document.getElementById('genBtn');
    if (btn) {
        btn.disabled  = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating…';
        setTimeout(function() {
            btn.disabled  = false;
            btn.innerHTML = '<i class="fas fa-play"></i> Generate';
            reportsCloseModal();
            reportsShowToast('Report generated successfully!');
        }, 1800);
    }
}

function quickDownload(reportId) {
    var now      = new Date();
    var today    = reportsDate(now);
    var firstDay = reportsDate(new Date(now.getFullYear(), now.getMonth(), 1));
    var genForm  = document.querySelector('#generateForm');
    var form     = document.createElement('form');
    form.method  = 'POST';
    form.action  = genForm ? genForm.action : '';
    form.target  = '_blank';
    var fields   = {
        _token:    (document.querySelector('meta[name="csrf-token"]') || {}).content || '',
        report_id: reportId, date_from: firstDay, date_to: today,
        format: 'csv', area: '', season: '',
    };
    Object.keys(fields).forEach(function(k) {
        var inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = k; inp.value = fields[k];
        form.appendChild(inp);
    });
    document.body.appendChild(form);
    form.submit();
    document.body.removeChild(form);
}

function filterByBadge(badge) {
    activeBadge = badge;
    document.querySelectorAll('.filter-chip').forEach(function(b) {
        b.classList.toggle('active', b.dataset.badge === badge);
    });
    applyAllFilters();
}

function filterReports() { applyAllFilters(); }

function applyAllFilters() {
    var q = ((document.getElementById('searchInput') || {}).value || '').toLowerCase();
    var visible = 0;
    document.querySelectorAll('.report-card').forEach(function(card) {
        var show = (activeBadge === 'all' || card.dataset.badge === activeBadge)
                && (!q || card.textContent.toLowerCase().indexOf(q) !== -1);
        card.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    var empty = document.getElementById('emptyState');
    if (empty) empty.style.display = visible === 0 ? 'block' : 'none';
}

function reportsShowToast(msg) {
    var el  = document.getElementById('rptToast');
    var txt = document.getElementById('rptToastMsg');
    if (!el) return;
    if (txt) txt.textContent = msg;
    el.classList.add('show');
    setTimeout(function() { el.classList.remove('show'); }, 3000);
}