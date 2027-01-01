// Collector Farmers page: All Farmers / My Submissions tabs.

function collFarmersCloseModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

function collFarmersSwitchTab(tabId, btn) {
    document.querySelectorAll('.tab-content').forEach(function (t) { t.classList.remove('active'); });
    document.querySelectorAll('.tab-btn').forEach(function (b) { b.classList.remove('active'); });
    document.getElementById(tabId)?.classList.add('active');
    if (btn) btn.classList.add('active');
}

function viewFarmer(f) {
    var rows = [
        ['Farmer ID', f.farmer_id],
        ['Name', f.name],
        ['Irrigation Area', f.irrigation_area],
        ['Contact', f.contact],
        ['Status', f.status || 'Active'],
        ['Farm Size', f.farm_size ? f.farm_size + ' ha' : ''],
        ['Crop Type', f.crop_type],
        ['Address', f.address],
        ['Total Paid', '₱' + parseFloat(f.total_paid || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 })],
    ];
    document.getElementById('viewFarmerBody').innerHTML = '<table style="width:100%;border-collapse:collapse;font-size:13px;">'
        + rows.map(function (r) {
            return '<tr style="border-bottom:1px solid var(--line);">'
                + '<td style="padding:8px 10px;color:var(--text-soft);font-weight:600;white-space:nowrap;">' + r[0] + '</td>'
                + '<td style="padding:8px 10px;color:var(--text);font-weight:500;">' + collectorEsc(r[1] || '—') + '</td>'
                + '</tr>';
        }).join('')
        + '</table>';
    document.getElementById('viewFarmerModal').classList.add('active');
}

// Activate/Deactivate button; posts #statusForm to Collector\FarmerController::updateStatus().
function toggleStatus(farmerId, current) {
    var newStatus = current === 'Active' ? 'Inactive' : 'Active';
    if (!confirm('Change status to ' + newStatus + '?')) return;
    document.getElementById('sf_farmer_id').value = farmerId;
    document.getElementById('sf_status').value = newStatus;
    document.getElementById('statusForm').requestSubmit();
}

// The Status filter reloads the list with ?status= (filtered on the server, paginated).
function collFarmerSetStatus(val) {
    var url = new URL(window.location.href);
    if (val) url.searchParams.set('status', val);
    else url.searchParams.delete('status');
    url.searchParams.delete('page');
    url.searchParams.delete('tab');
    if (typeof window.navigate === 'function') {
        window.navigate(url.toString(), true);
    } else {
        window.location.href = url.toString();
    }
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') collFarmersCloseModal('viewFarmerModal');
});
