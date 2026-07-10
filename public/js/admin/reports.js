// ============================================================
// FILE: public/js/admin/reports.js  — FULL REPLACEMENT
// ============================================================

var activeBadge = 'all';

function openGenerateModal(reportId, reportTitle) {
    var overlay = document.getElementById('rptOverlay');
    var box     = document.getElementById('rptBox');
    if (!overlay || !box) return;

    // Populate fields
    document.getElementById('genReportId').value    = reportId;
    document.getElementById('rptTitle').textContent = reportTitle;

    var today    = new Date();
    var firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
    document.getElementById('genFrom').value = firstDay.toISOString().split('T')[0];
    document.getElementById('genTo').value   = today.toISOString().split('T')[0];

    var genArea = document.getElementById('genArea');
    if (genArea) genArea.value = '';
    var genSeason = document.getElementById('genSeason');
    if (genSeason) genSeason.value = '';

    // Show/hide season field
    var matchCard = document.querySelector('.report-card[data-report-id="' + reportId + '"]');
    var seasonWrap = document.getElementById('genSeasonWrap');
    if (seasonWrap) seasonWrap.style.display = (matchCard && matchCard.dataset.hasSeason === '1') ? 'block' : 'none';

    // Reset submit button
    var btn = document.getElementById('genBtn');
    if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-play"></i> Generate'; }

    // Clean up any stale copies left in <body> from earlier visits to this
    // page (navigate.js swaps .main-content but never removes elements a
    // prior visit had already relocated straight under <body>).
    document.querySelectorAll('#rptOverlay, #rptBox').forEach(function(el) {
        if (el !== overlay && el !== box) el.remove();
    });

    // Move both to <body> — escapes overflow:hidden / pointer-events from navigate.js
    if (overlay.parentElement !== document.body) document.body.appendChild(overlay);
    if (box.parentElement     !== document.body) document.body.appendChild(box);

    // Force-clear any pointer-events:none left by navigate.js on .main-content
    var mc = document.querySelector('.main-content');
    if (mc) mc.style.pointerEvents = '';

    // Show both elements — display:block for overlay, display:flex for box
    overlay.style.display = 'block';
    box.style.display     = 'flex';
}

function closeModal() {
    var overlay = document.getElementById('rptOverlay');
    var box     = document.getElementById('rptBox');
    if (overlay) overlay.style.display = 'none';
    if (box)     box.style.display     = 'none';
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') closeModal();
});

function handleGenerate(e) {
    var btn = document.getElementById('genBtn');
    if (btn) {
        btn.disabled  = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating…';
        setTimeout(function() {
            btn.disabled  = false;
            btn.innerHTML = '<i class="fas fa-play"></i> Generate';
            closeModal();
            showToast('Report generated successfully!');
        }, 1800);
    }
}

function quickDownload(reportId) {
    var today    = new Date().toISOString().split('T')[0];
    var firstDay = new Date(new Date().getFullYear(), new Date().getMonth(), 1).toISOString().split('T')[0];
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

function showToast(msg) {
    var el  = document.getElementById('rptToast');
    var txt = document.getElementById('rptToastMsg');
    if (!el) return;
    if (txt) txt.textContent = msg;
    el.classList.add('show');
    setTimeout(function() { el.classList.remove('show'); }, 3000);
}