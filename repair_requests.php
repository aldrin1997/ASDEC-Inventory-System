<?php
session_start();
require 'db_config.php'; 

// --- AUTH & PROFILE LOGIC ---
$is_logged_in = isset($_SESSION['user_id']); 
$upload_dir = 'uploads/profile_pictures/'; 
$username = $_SESSION['username'] ?? 'User';
$user_role = ''; // Default role
$display_src = "";    // Start empty to force the logic to find the file

if (!$is_logged_in) { header('Location: login.php'); exit; }

$is_db_connected = isset($pdo) && $pdo instanceof PDO;
if ($is_db_connected) {
    try {
        // 1. Fetch with role included
        $stmt = $pdo->prepare("SELECT username, profile_picture FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]); 
        
        // 2. Use FETCH_ASSOC to match user_dashboard.php logic
        $user = $stmt->fetch(PDO::FETCH_ASSOC); 
        
        if ($user) {
            $username = $user['username'];
            $user_role = $user['role'] ?? 'guest';
            
            // 3. Construct the absolute path for the server to check
            $full_path = __DIR__ . DIRECTORY_SEPARATOR . $upload_dir . $user['profile_picture'];
            
            // 4. Verification logic
            if (!empty($user['profile_picture']) && file_exists($full_path)) {
                $display_src = $upload_dir . $user['profile_picture'];
            }
        }
    } catch (PDOException $e) { error_log($e->getMessage()); }
}

// 5. Final Fallback: Only use initials if display_src is still empty
if (empty($display_src)) {
    $display_src = "https://ui-avatars.com/api/?name=" . urlencode($username) . "&background=0B666A&color=fff";
}

// 4. Final Fallback: If display_src is still empty, use the Initials
if (empty($display_src)) {
    $display_src = "https://ui-avatars.com/api/?name=" . urlencode($username) . "&background=0B666A&color=fff";
}
/// --- FETCH VEHICLE REQUESTS ---
$vehicle_requests = [];
try {
    // Added r.noted_by to the SELECT statement
    $sql_v = "SELECT r.*, r.noted_by, v.unit_no, v.plate_no, u.username as prepared_by_name 
              FROM repair_requests r
              JOIN vehicles v ON r.vehicle_id = v.id 
              LEFT JOIN users u ON r.user_id = u.id
              WHERE r.asset_type = 'Vehicle' AND r.status = 'Pending'
              ORDER BY r.date_request DESC";
    $vehicle_requests = $pdo->query($sql_v)->fetchAll();
} catch (PDOException $e) { error_log($e->getMessage()); }

// --- FETCH EQUIPMENT REQUESTS ---
$equipment_requests = [];
try {
    // Added r.noted_by to the SELECT statement
    $sql_e = "SELECT r.*, r.noted_by, u.username as prepared_by_name 
              FROM repair_requests r
              LEFT JOIN users u ON r.user_id = u.id
              WHERE r.asset_type = 'Equipment' AND r.status = 'Pending'
              ORDER BY r.date_request DESC";
    $equipment_requests = $pdo->query($sql_e)->fetchAll();
} catch (PDOException $e) { error_log($e->getMessage()); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Repair Requests | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root { --primary-teal: #0B666A; --hover-teal: #074d50; --bg-light: #F4F7F6; }
        body { background-color: var(--bg-light); font-family: 'Inter', sans-serif; }
        .navbar { box-shadow: 0 2px 4px rgba(0,0,0,0.08); background: #fff !important; }
        .navbar-profile-pic { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; border: 2px solid var(--primary-teal); }
        #sidebar-menu { width: 260px; background: #fff; height: calc(100vh - 60px); position: sticky; top: 60px; box-shadow: 1px 0 10px rgba(0,0,0,0.03); padding-top: 20px; }
        #sidebar-menu .nav-link { color: var(--primary-teal); padding: 12px 25px; font-weight: 500; margin: 4px 15px; border-radius: 8px; transition: 0.2s; }
        #sidebar-menu .nav-link:hover, #sidebar-menu .nav-link.active { background: var(--primary-teal) !important; color: #fff !important; }
        .card { border: none; border-radius: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
@media print {
    /* Ensure the logo doesn't disappear or resize oddly */
    img { max-width: 100%; height: auto; }
    
    #printableArea {
        padding: 0 !important;
        margin: 0 !important;
        border: none !important;
    }

    /* Force background colors (Yellow headers) to show in print */
    .bg-warning {
        background-color: #ffc107 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    /* Keep the header clean */
    .d-flex { display: flex !important; }
    .align-items-center { align-items: center !important; }
}
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand" href="user_dashboard.php"><img src="image/LOGO.png" height="35"></a>
        <div class="ms-auto d-flex align-items-center">
            <div class="text-end me-3 d-none d-md-block">
                <p class="mb-0 fw-bold small"><?php echo htmlspecialchars($username); ?></p>
                <p class="mb-0 text-muted small" style="font-size: 0.75rem;"><?php echo ucwords($user_role); ?></p>
            </div>
            <img src="<?php echo $display_src; ?>" class="navbar-profile-pic">
        </div>
    </div>
</nav>

<div class="d-flex">
    <div id="sidebar-menu" class="pt-4">
        <ul class="nav flex-column">
            <li class="nav-item"><a href="user_dashboard.php" class="nav-link"><i class="fas fa-th-large me-2"></i> Dashboard</a></li>
            <li class="nav-item"><a href="equipment.php" class="nav-link "><i class="fas fa-tools me-2"></i> Equipment</a></li>
            <li class="nav-item"><a href="materials.php" class="nav-link "><i class="fas fa-boxes me-2"></i> Materials</a></li>
            <li class="nav-item"><a href="repair_requests.php" class="nav-link active"><i class="fas fa-clipboard-list me-2"></i> Repair Requests</a></li>
            <li class="nav-item"><a href="maintenance.php" class="nav-link "><i class="fas fa-wrench me-2"></i> Maintenance</a></li>
            <li class="nav-item"><a href="renewals.php" class="nav-link"><i class="fas fa-file-contract me-2"></i> Renewals</a></li>
            <li class="nav-item mt-5"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
        </ul>
    </div>

    <main class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold m-0 text-dark">Repair Requests Hub</h4>
            <div>
                <button class="btn btn-secondary" onclick="openMasterlist()">
        <i class="fas fa-list me-2"></i> Masterlist
    </button>
                <a href="vehicle_repair_request.php" class="btn btn-primary me-2 shadow-sm">
                    <i class="fas fa-truck me-2"></i>New Vehicle (VRR)
                </a>
                <a href="equipment_repair_request.php" class="btn btn-warning shadow-sm">
                    <i class="fas fa-tractor me-2"></i>New Equipment (ERR)
                </a>
            </div>
        </div>
<div class="card">
    <div class="card-header bg-white">
        <ul class="nav nav-tabs card-header-tabs" id="repairTabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active fw-bold" id="vehicle-tab" data-bs-toggle="tab" data-bs-target="#vehicles" type="button">
                    <i class="fas fa-truck me-2"></i>VEHICLES
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link fw-bold" id="equipment-tab" data-bs-toggle="tab" data-bs-target="#equipment" type="button">
                    <i class="fas fa-tractor me-2"></i>EQUIPMENT
                </button>
            </li>
        </ul>
    </div>
    
    <div class="card-body">
        <div class="tab-content">
            <div class="tab-pane fade show active" id="vehicles">
                <table class="table table-hover">
                    <thead class="table-warning">
                        <tr>
                            <th>Series No.</th>
                            <th>Unit No.</th>
                            <th>Plate No.</th>
                            <th>Odometer</th>
                            <th>Prepared By</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vehicle_requests as $row): ?>
                        <tr>
                            <td><?= $row['series_no'] ?></td>
                            <td><?= $row['unit_no'] ?></td>
                            <td><?= $row['plate_no'] ?></td>
                            <td><?= $row['odometer'] ?> km</td>
                            <td><?= $row['prepared_by_name'] ?></td>
                            <td class="text-center">


<div class="btn-group">
<button class="btn btn-sm btn-outline-primary view-btn" 
        data-info='<?= json_encode($row) ?>'>
    <i class="fas fa-eye"></i> View
</button>

<button class="btn btn-sm btn-outline-success mx-1" 
        onclick="updateStatus(<?= $row['id'] ?>, 'Approved', '<?= $row['series_no'] ?>', '<?= $row['unit_no'] ?>')" 
        title="Approve">
    <i class="fas fa-check"></i>
</button>

        <button class="btn btn-sm btn-outline-danger" 
                onclick="updateStatus(<?= $row['id'] ?>, 'Rejected', '<?= $row['series_no'] ?>')" 
                title="Deny">
            <i class="fas fa-times"></i>
        </button>
    </div>
</td>
                            
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="tab-pane fade" id="equipment">
                <table class="table table-hover">
                    <thead class="table-primary text-white">
                        <tr>
                            <th>Series No.</th>
                            <th>Equipment ID (Unit)</th>
                            <th>Subject</th>
                            <th>Hour Meter</th>
                            <th>Prepared By</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($equipment_requests as $row): ?>
                        <tr>
                            <td><?= $row['series_no'] ?></td>
                            <td><?= $row['vehicle_id'] ?></td> <td><?= $row['subject'] ?></td>
                            <td><?= $row['odometer'] ?> hrs</td>
                            <td><?= $row['prepared_by_name'] ?></td>
                            <td class="text-center">

<div class="btn-group">
<button class="btn btn-sm btn-outline-primary view-btn" 
        data-info='<?= json_encode($row) ?>' 
        title="View Full Form">
    <i class="fas fa-eye"></i> View Form
</button>

<button class="btn btn-sm btn-outline-success mx-1" 
        onclick="updateStatus(<?= $row['id'] ?>, 'Approved', '<?= $row['series_no'] ?>', '<?= $row['vehicle_id'] ?>')" 
        title="Approve">
    <i class="fas fa-check"></i>
</button>

        <button class="btn btn-sm btn-outline-danger" 
                onclick="updateStatus(<?= $row['id'] ?>, 'Rejected', '<?= $row['series_no'] ?>')" 
                title="Deny">
            <i class="fas fa-times"></i>
        </button>
    </div>
</td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="viewModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0">
            <div class="modal-header" id="modalHeaderColor">
                <h5 class="modal-title text-uppercase fw-bold" id="viewModalLabel">Repair Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-0" id="modal_content">
                </div>
            <div class="modal-footer bg-light d-print-none">
                <button type="button" class="btn btn-dark" onclick="printForm()">
                    <i class="fas fa-print me-2"></i>Print Form
                </button>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
    // --- MASTERLIST FUNCTION ---
function openMasterlist() {
    // Redirects to the masterlist page. Ensure this file exists.
    window.location.href = 'repair_masterlist.php'; 
}

// --- PRINT FUNCTION ---
function printForm() {
    const content = document.getElementById('printableArea').innerHTML;
    const win = window.open('', '_blank');
    win.document.write(`<html><head><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"></head><body onload="window.print();window.close()"><div class="container mt-4">${content}</div></body></html>`);
    win.document.close();
}
// Locate this function in your repair_requests.php
function updateStatus(id, status, seriesNo, unitNo) { // Added unitNo parameter
    let reason = null;

    if (status === 'Rejected') {
        reason = prompt(`Please enter the reason for denying request ${seriesNo}:`);
        if (reason === null) return; 
        if (reason.trim() === "") {
            alert("A reason is required to deny a request.");
            return;
        }
    } else {
        if (!confirm(`Are you sure you want to APPROVE and schedule request ${seriesNo}?`)) return;
    }

    $.ajax({
        url: 'update_request_status.php',
        type: 'POST',
        data: { 
            id: id, 
            status: status,
            denial_reason: reason,
            unit_no: unitNo // ADD THIS LINE to fix the SQL error
        },
        dataType: 'json',
        success: function(response) {
            if (response.success) {
                alert(`Request ${seriesNo} has been ${status.toLowerCase()}.`);
                location.reload(); 
            } else {
                alert('Database Error: ' + response.message);
            }
        },
        error: function(xhr) {
            console.error(xhr.responseText);
            alert('Server error. Check console for details.');
        }
    });
}

// --- MASTERLIST FUNCTION ---
function openMasterlist() {
    window.location.href = 'repair_masterlist.php';
}

$(document).ready(function() {
    // ... rest of your View Modal code ...
});
$(document).ready(function() {
    $(document).on('click', '.view-btn', function() {
        const data = $(this).data('info') || JSON.parse($(this).attr('data-request'));
        if (!data) return;

        const isEquipment = (data.asset_type === 'Equipment');
        const header = $('#modalHeaderColor');
        
        // 1. Theme and Title Styling
        if (isEquipment) {
            $('#viewModalLabel').text('EQUIPMENT REPAIR REQUEST');
            header.removeClass('bg-warning text-dark').addClass('bg-primary text-white');
        } else {
            $('#viewModalLabel').text('VEHICLE REPAIR REQUEST');
            header.removeClass('bg-primary text-white').addClass('bg-warning text-dark');
        }

        // 2. Comprehensive Template (Mapped to your ERR and VRR forms)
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
                    ${isEquipment ? 'Equipment' : 'Vehicle'} Repair Request Form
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

<div class="row mt-5 text-center small signatory-row">
    <div class="col-4">
        <div class="border-bottom border-dark mx-auto w-75 fw-bold text-uppercase" style="min-height: 20px;">
            ${data.prepared_by_name || 'Requester'}
        </div>
        <div class="fw-bold mt-1">Prepared By:</div>
        <div class="text-muted" style="font-size: 10px;">(Name and Signature)</div>
    </div>
    
<div class="col-4">
    <div class="border-bottom border-dark mx-auto w-75 fw-bold text-uppercase">
        ${data.noted_by || ''}
    </div>
    <div class="fw-bold mt-1">Noted By:</div>
</div>

    <div class="col-4">
        <div class="border-bottom border-dark mx-auto w-75 fw-bold text-uppercase" style="min-height: 20px;">
            &nbsp;
        </div>
        <div class="fw-bold mt-1">Approved By:</div>
        <div class="text-muted" style="font-size: 10px;">(Name and Signature)</div>
    </div>
</div>
        `;

        // 3. Fetch Dynamic Rows (Parts)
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

        // 4. Safe Image Rendering
        const renderImgs = (json, containerId) => {
            const container = document.getElementById(containerId);
            try {
                // Handle cases where data is already an object or needs parsing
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

        // Show Modal
        const viewModal = new bootstrap.Modal(document.getElementById('viewModal'));
        viewModal.show();
    });
});

function printForm() {
    const content = document.getElementById('printableArea').innerHTML;
    const win = window.open('', '_blank');
    win.document.write(`<html><head><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css"></head><body onload="window.print();window.close()"><div class="container mt-4">${content}</div></body></html>`);
    win.document.close();
}

</script>
</body>
</html>