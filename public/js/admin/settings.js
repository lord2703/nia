// public/js/admin/settings.js
// Dark mode is handled inline in settings.blade.php
// This file handles any additional settings page UI.

document.addEventListener('DOMContentLoaded', function () {
    // Number inputs: prevent negative
    document.querySelectorAll('input[type="number"]').forEach(inp => {
        inp.addEventListener('input', function () {
            if (parseFloat(this.value) < 0) this.value = 0;
        });
    });

    // Short delay ensures AJAX-rendered content (#areasList) exists
    setTimeout(loadIrrigationAreas, 80);
});

// ── Also re-load whenever the settings page is navigated to via AJAX ──
// (admin.blade.php uses navigate.js which dispatches 'page:loaded')
document.addEventListener('page:loaded', function () {
    setTimeout(loadIrrigationAreas, 80);
});

// ── Irrigation Areas auto-load ────────────────────────────────
function loadIrrigationAreas() {
    var list = document.getElementById('areasList');
    if (!list) return; // Not on settings page — skip silently
    list.innerHTML = '<div style="text-align:center;padding:20px;color:#94a3b8;">'
        + '<i class="fas fa-spinner fa-spin" style="font-size:18px;margin-bottom:8px;display:block;"></i>'
        + 'Loading areas...</div>';
    fetch(AREAS_GET_URL, { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (data.success) {
                renderAreas(data.areas);
            } else {
                list.innerHTML = '<div style="color:#e74c3c;padding:12px;">'
                    + '<i class="fas fa-exclamation-circle"></i> Failed to load areas.</div>';
            }
        })
        .catch(function () {
            list.innerHTML = '<div style="color:#e74c3c;padding:12px;">'
                + '<i class="fas fa-exclamation-circle"></i> Network error. '
                + '<a href="#" onclick="loadIrrigationAreas();return false;">Retry</a></div>';
        });
}