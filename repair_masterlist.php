<?php
session_start();
require 'db_config.php'; 

if (!isset($_SESSION['user_id'])) { header('Location: login.php'); exit; }

$username = $_SESSION['username'] ?? 'User';

// --- FETCH ALL NON-PENDING REQUESTS ---
$masterlist = [];
try {
    // Select all columns including rejection_reason
    $sql = "SELECT r.*, v.unit_no, u.username as prepared_by_name 
            FROM repair_requests r
            LEFT JOIN vehicles v ON r.vehicle_id = v.id 
            LEFT JOIN users u ON r.user_id = u.id
            WHERE r.status IN ('Approved', 'Rejected')
            ORDER BY r.date_request DESC";
    $masterlist = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { 
    error_log($e->getMessage()); 
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Repair Masterlist | ASDEC Builders</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --primary-teal: #0B666A; --bg-light: #F4F7F6; }
        body { background-color: var(--bg-light); font-family: 'Inter', sans-serif; }
        .status-Approved { background-color: #d1e7dd; color: #0f5132; padding: 4px 8px; border-radius: 5px; font-weight: bold; }
        .status-Rejected { background-color: #f8d7da; color: #842029; padding: 4px 8px; border-radius: 5px; font-weight: bold; }
    </style>
</head>
<body>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="fw-bold"><i class="fas fa-history me-2"></i>Repair Request Masterlist</h4>
        <a href="repair_requests.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Hub
        </a>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Date</th>
                        <th>Series No.</th>
                        <th>Asset Type</th>
                        <th>Unit No.</th>
                        <th>Status</th>
                        <th>Noted By</th>
                        <th class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($masterlist as $row): ?>
                    <tr>
                        <td><?= date('M d, Y', strtotime($row['date_request'])) ?></td>
                        <td class="fw-bold"><?= $row['series_no'] ?></td>
                        <td><?= $row['asset_type'] ?></td>
                        <td><?= $row['asset_type'] == 'Vehicle' ? htmlspecialchars($row['unit_no'] ?? 'N/A') : htmlspecialchars($row['vehicle_id'] ?? 'N/A') ?></td>
                        <td><span class="status-<?= $row['status'] ?>"><?= $row['status'] ?></span></td>
                        <td><?= htmlspecialchars($row['noted_by'] ?? 'N/A') ?></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-primary view-btn" data-info='<?= json_encode($row) ?>'>
                                <i class="fas fa-eye me-1"></i>View Form
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0">
            <div class="modal-header" id="modalHeaderColor">
                <h5 class="modal-title text-uppercase fw-bold" id="viewModalLabel">Archive Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" id="modal_content"></div>
            <div class="modal-footer bg-light d-print-none">
                <button type="button" class="btn btn-dark" onclick="printForm()">
                    <i class="fas fa-print me-2"></i>Print
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
$(document).ready(function() {
    $(document).on('click', '.view-btn', function() {
        const data = $(this).data('info');
        if (!data) return;

        const isEquipment = (data.asset_type === 'Equipment');
        const header = $('#modalHeaderColor');
        
        // Match header styling from repair_requests.php
        if (isEquipment) {
            $('#viewModalLabel').text('EQUIPMENT REPAIR REQUEST ARCHIVE');
            header.removeClass('bg-warning text-dark').addClass('bg-primary text-white');
        } else {
            $('#viewModalLabel').text('VEHICLE REPAIR REQUEST ARCHIVE');
            header.removeClass('bg-primary text-white').addClass('bg-warning text-dark');
        }

        // Professional Template from repair_requests.php
        document.getElementById('modal_content').innerHTML = `
            <div id="printableArea" class="p-4 bg-white mx-auto" style="color: #000; font-family: Arial, sans-serif;">
                <div class="d-flex align-items-center mb-2 pb-2 border-bottom border-dark">
                    <div style="flex: 0 0 100px;"><img src="image/LOGO.png" style="width: 90px;"></div>
                    <div class="text-center flex-grow-1">
                        <h5 class="fw-bold mb-0">ASDEC BUILDERS CORPORATION</h5>
                        <p class="small mb-0">225 BANLAT ROAD, TANDANG SORA QC.</p>
                        <p style="font-size: 0.65rem;" class="mb-0">Tel No. 7006-7314 | Email: asdecbuilders@yahoo.com</p>
                    </div>
                    <div class="text-end" style="flex: 0 0 180px;">
                        <div class="fw-bold small">Series Number:<br>
                        <span class="text-danger" style="font-size: 1.1rem;">${data.series_no}</span></div>
                    </div>
                </div>

                <div class="${isEquipment ? 'bg-primary text-white' : 'bg-warning text-dark'} text-center fw-bold py-1 border border-dark mb-2 text-uppercase">
                    ${isEquipment ? 'Equipment' : 'Vehicle'} Repair Request (Archive)
                </div>

                <table class="table table-bordered border-dark table-sm mb-2 small">
                    <tr>
                        <td class="bg-light fw-bold" style="width:15%">SUBJECT:</td>
                        <td class="fw-bold text-danger text-uppercase">${data.subject || 'REPAIR AND REPLACEMENT PARTS'}</td>
                    </tr>
                </table>

                <div class="bg-light border border-dark border-bottom-0 text-center fw-bold py-1 small">LOCATION DETAILS</div>
                <table class="table table-bordered border-dark table-sm mb-2 small">
                    <tr>
                        <td class="bg-light fw-bold w-20">Project Name:</td><td>${data.project_name || 'N/A'}</td>
                        <td class="bg-light fw-bold w-20">Date Request:</td><td>${data.date_request}</td>
                    </tr>
                    <tr>
                        <td class="bg-light fw-bold">Location:</td><td>${data.project_location || data.location || 'N/A'}</td>
                        <td class="bg-light fw-bold">Date Needed:</td><td>${data.date_needed || 'N/A'}</td>
                    </tr>
                </table>

                <div class="bg-light border border-dark border-bottom-0 text-center fw-bold py-1 small">${isEquipment ? 'EQUIPMENT' : 'VEHICLE'} DETAILS</div>
                <table class="table table-bordered border-dark table-sm mb-2 small">
                    <tr>
                        <td class="bg-light fw-bold w-15">Unit No:</td><td class="fw-bold">${isEquipment ? data.vehicle_id : data.unit_no}</td>
                        <td class="bg-light w-15">Model:</td><td>${data.model || 'N/A'}</td>
                        <td class="bg-light w-15">Brand:</td><td>${data.brand || 'N/A'}</td>
                    </tr>
                    <tr>
                        <td class="bg-light">Serial No:</td><td>${data.serial_no || 'N/A'}</td>
                        <td class="bg-light">Reading:</td><td>${data.odometer} ${isEquipment ? 'Hrs' : 'KM'}</td>
                        <td class="bg-light">${isEquipment ? 'Operator:' : 'Driver:'}</td><td>${data.operator_name || data.driver_name || 'N/A'}</td>
                    </tr>
                </table>

                <div class="bg-light border border-dark border-bottom-0 text-center fw-bold py-1 small">LIST OF PARTS TO REPAIR/REPLACE</div>
                <table class="table table-bordered border-dark table-sm mb-3 text-center small">
                    <thead><tr class="bg-light"><th>Qty</th><th>Item Description</th><th>Reason</th></tr></thead>
                    <tbody id="modal_parts_body"><tr><td colspan="3">Loading items...</td></tr></tbody>
                </table>

                <div class="row g-1 mb-4">
                    <div class="col-6">
                        <div class="bg-light border border-dark text-center fw-bold py-1 small">UNIT PHOTOS</div>
                        <div id="modal_unit_imgs" class="d-flex gap-1 flex-wrap border border-dark p-2" style="min-height: 80px;"></div>
                    </div>
                    <div class="col-6">
                        <div class="bg-light border border-dark text-center fw-bold py-1 small">DAMAGE PHOTOS</div>
                        <div id="modal_dmg_imgs" class="d-flex gap-1 flex-wrap border border-dark p-2" style="min-height: 80px;"></div>
                    </div>
                </div>

                ${data.status === 'Rejected' ? `
                    <div class="alert alert-danger mb-4">
                        <strong>Reason for Denial:</strong> ${data.rejection_reason || 'No reason provided.'}
                    </div>
                ` : ''}

                <div class="row mt-5 text-center small signatory-row">
                    <div class="col-4">
                        <div class="border-bottom border-dark mx-auto w-75 fw-bold text-uppercase">${data.prepared_by_name || 'Requester'}</div>
                        <div class="fw-bold mt-1">Prepared By:</div>
                    </div>
                    <div class="col-4">
                        <div class="border-bottom border-dark mx-auto w-75 fw-bold text-uppercase">${data.noted_by || ''}</div>
                        <div class="fw-bold mt-1">Noted By:</div>
                    </div>
                    <div class="col-4">
                        <div class="border-bottom border-dark mx-auto w-75 fw-bold text-uppercase text-success">${data.status === 'Approved' ? 'APPROVED' : '&nbsp;'}</div>
                        <div class="fw-bold mt-1">Status:</div>
                    </div>
                </div>
            </div>
        `;

        // Fetch Dynamic Rows (Parts)
        fetch(`get_request_items.php?id=${data.id}`)
            .then(res => res.json())
            .then(items => {
                const tbody = document.getElementById('modal_parts_body');
                tbody.innerHTML = '';
                if(items.length > 0) {
                    items.forEach(i => {
                        tbody.innerHTML += `<tr><td>${i.qty}</td><td class="text-start ps-2">${i.item}</td><td class="text-start ps-2">${i.reason}</td></tr>`;
                    });
                } else {
                    tbody.innerHTML = '<tr><td colspan="3">No parts listed.</td></tr>';
                }
            });

        // Image Rendering logic from repair_requests.php
        const renderImgs = (json, containerId) => {
            const container = document.getElementById(containerId);
            try {
                const paths = (typeof json === 'string') ? JSON.parse(json) : json;
                if(paths && Array.isArray(paths) && paths.length > 0) {
                    paths.forEach(p => {
                        container.innerHTML += `<img src="${p}" style="width:70px; height:70px; object-fit:cover; border:1px solid #ddd;">`;
                    });
                } else { throw new Error(); }
            } catch(e) { container.innerHTML = '<span class="text-muted small p-2">No photos.</span>'; }
        };

        renderImgs(data.unit_images, 'modal_unit_imgs');
        renderImgs(data.damage_images, 'modal_dmg_imgs');

        const viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
        viewModal.show();
    });
});
</script>
</body>
</html>