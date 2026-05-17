// public/js/admin/settings.js
// Loaded globally — all functions must guard against running on wrong pages.

document.addEventListener('DOMContentLoaded', function () {
    // Number inputs: prevent negative values
    document.querySelectorAll('input[type="number"]').forEach(function (inp) {
        inp.addEventListener('input', function () {
            if (parseFloat(this.value) < 0) this.value = 0;
        });
    });

    // Only load areas if we're on the settings page
    setTimeout(loadIrrigationAreas, 80);
});

// Re-load when AJAX navigation lands on the settings page
document.addEventListener('page:loaded', function () {
    setTimeout(loadIrrigationAreas, 80);
});

// ── Irrigation Areas ──────────────────────────────────────────
function loadIrrigationAreas() {
    // GUARD: AREAS_GET_URL is only defined in settings.blade.php @section('scripts').
    // Without this check, calling this function on other pages throws
    // "ReferenceError: AREAS_GET_URL is not defined".
    if (typeof AREAS_GET_URL === 'undefined') return;

    var list = document.getElementById('areasList');
    if (!list) return; // DOM element not present — not on settings page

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