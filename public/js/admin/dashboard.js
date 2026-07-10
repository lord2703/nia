// public/js/admin/dashboard.js
// Chart building + delinquency filter logic for the admin dashboard.
// Data (chart_labels, chart_values, etc.) used to be passed in via a
// window.dashboardData global set in an inline <script> inside
// @section('scripts') — but that section lives outside the region
// navigate.js swaps on AJAX navigation, so the chart only ever
// initialized on a hard page load/refresh and stayed blank if you
// reached the Dashboard via a sidebar click or any other tab/card
// navigation instead. Reading the data from a data-* element inside
// @section('content') fixes that, since it's re-rendered on every AJAX
// swap and we re-read it on the page:loaded event navigate.js dispatches.
function initDashboardPageData() {
    var d = document.getElementById('dashboardPageData');
    if (!d) return; // not on the Dashboard page right now
    var data;
    try {
        data = JSON.parse(d.dataset.dashboard);
    } catch (e) {
        console.warn('Dashboard chart data failed to parse:', e);
        return;
    }
    initDashboardCharts(data);
}
initDashboardPageData();
document.addEventListener('page:loaded', initDashboardPageData);

function initDashboardCharts(data) {
    if (typeof Chart === 'undefined') {
        setTimeout(function () { initDashboardCharts(data); }, 50);
        return;
    }

    var trendLabels   = data.trendLabels   || [];
    var trendValues   = data.trendValues   || [];
    var seasonLabels  = data.seasonLabels  || [];
    var seasonPaid    = data.seasonPaid    || [];
    var seasonPending = data.seasonPending || [];
    var seasonOverdue = data.seasonOverdue || [];
    var statusCounts  = data.statusCounts  || [0, 0, 0];

    var activeChart = null;

    var tip = {
        backgroundColor: 'rgba(10, 77, 140, 0.92)',
        titleColor: '#fff',
        bodyColor: '#fff',
        borderColor: '#2ecc71',
        borderWidth: 1,
        padding: 10
    };

    var axes = {
        y: {
            beginAtZero: true,
            grid: { color: 'rgba(0, 0, 0, 0.05)' },
            ticks: {
                color: '#4a5568',
                font: { size: 11 },
                callback: function (v) { return '\u20B1' + Number(v).toLocaleString(); }
            }
        },
        x: { grid: { display: false }, ticks: { color: '#4a5568', font: { size: 11 } } }
    };

    function pesoFmt(ctx) {
        return ' \u20B1' + Number(ctx.parsed.y).toLocaleString('en-PH', { minimumFractionDigits: 2 });
    }

    function buildTrend() {
        return {
            type: 'line',
            data: {
                labels: trendLabels.length ? trendLabels : ['No Data'],
                datasets: [{
                    label: 'Collected',
                    data: trendLabels.length ? trendValues : [0],
                    borderColor: '#2ecc71',
                    backgroundColor: 'rgba(46, 204, 113, 0.12)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#2ecc71',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: Object.assign({}, tip, { callbacks: { label: pesoFmt } })
                },
                scales: axes
            }
        };
    }

    function buildSeasonal() {
        return {
            type: 'bar',
            data: {
                labels: seasonLabels.length ? seasonLabels : ['No Data'],
                datasets: [
                    { label: 'Paid', data: seasonLabels.length ? seasonPaid : [0], backgroundColor: '#2ecc71', borderRadius: 6 },
                    { label: 'Pending', data: seasonLabels.length ? seasonPending : [0], backgroundColor: '#f39c12', borderRadius: 6 },
                    { label: 'Overdue', data: seasonLabels.length ? seasonOverdue : [0], backgroundColor: '#e74c3c', borderRadius: 6 }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { font: { size: 12, weight: '600' }, padding: 14 } },
                    tooltip: Object.assign({}, tip, {
                        callbacks: {
                            label: function (ctx) {
                                return ' ' + ctx.dataset.label + ': \u20B1' + Number(ctx.parsed.y).toLocaleString('en-PH', { minimumFractionDigits: 2 });
                            }
                        }
                    })
                },
                scales: axes
            }
        };
    }

    function buildDelinquency() {
        var total = statusCounts[0] + statusCounts[1] + statusCounts[2];
        if (!total) {
            return {
                type: 'doughnut',
                data: { labels: ['No Data'], datasets: [{ data: [1], backgroundColor: ['rgba(0,0,0,0.08)'], borderWidth: 1 }] },
                options: { responsive: true, maintainAspectRatio: false, cutout: '65%', plugins: { legend: { display: false }, tooltip: { enabled: false } } }
            };
        }
        return {
            type: 'doughnut',
            data: {
                labels: ['Paid', 'Pending', 'Overdue'],
                datasets: [{ data: statusCounts, backgroundColor: ['#2ecc71', '#f39c12', '#e74c3c'], borderColor: '#fff', borderWidth: 3, hoverOffset: 10 }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 18, font: { size: 13, weight: '600' } } },
                    tooltip: Object.assign({}, tip, {
                        callbacks: {
                            label: function (ctx) {
                                var pct = ((ctx.parsed / total) * 100).toFixed(1);
                                return ' ' + ctx.label + ': ' + ctx.parsed + ' (' + pct + '%)';
                            }
                        }
                    })
                }
            }
        };
    }

    var titles = { trend: 'Contribution Trends (Last 6 Months)', seasonal: 'Seasonal Comparison', delinquency: 'Delinquency Rate' };
    var builders = { trend: buildTrend, seasonal: buildSeasonal, delinquency: buildDelinquency };

    window.switchChart = function (type) {
        ['Trend', 'Seasonal', 'Delinquency'].forEach(function (t) {
            var btn = document.getElementById('btn' + t);
            if (btn) btn.classList.toggle('active', t.toLowerCase() === type);
        });
        var titleEl = document.getElementById('chartTitle');
        if (titleEl) titleEl.textContent = titles[type] || '';
        if (activeChart) { activeChart.destroy(); activeChart = null; }
        var canvas = document.getElementById('mainChart');
        if (!canvas) return;
        activeChart = new Chart(canvas, builders[type]());
    };

    window.filterDelinquent = function (status, btn) {
        document.querySelectorAll('#delinquentFilterRow .filter-chip-sm').forEach(function (c) {
            c.classList.remove('active');
        });
        btn.classList.add('active');
        document.querySelectorAll('#delinquentTable tbody tr').forEach(function (row) {
            row.style.display = (status === 'all' || row.dataset.status === status) ? '' : 'none';
        });
    };

    switchChart('trend');

    var urlFilter = new URLSearchParams(window.location.search).get('filter');
    if (urlFilter) {
        var matchBtn = Array.from(document.querySelectorAll('#delinquentFilterRow .filter-chip-sm'))
            .find(function (b) { return b.textContent.trim().startsWith(urlFilter); });
        if (matchBtn) filterDelinquent(urlFilter, matchBtn);
    }
}    